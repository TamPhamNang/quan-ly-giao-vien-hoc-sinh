<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Teacher\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\{Queries, WorkspaceController};
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;
use SongKEdu\GiaoVienHocSinh\Shared\DisplayState;
use SongKEdu\GiaoVienHocSinh\Scheduling\TeachingChanges;
use SongKEdu\HocVu\Enrollments\EnrollmentService;
use SongKEdu\GiaoVienHocSinh\{Attendance\AttendanceService, Gradebooks\GradebookService, Requests\LearningRequests};

final class TeachingController extends WorkspaceController
{
    public function __construct(AuthService $auth,Queries $q,private AttendanceService $attendance,
        private EnrollmentService $enrollment,private GradebookService $grades,private LearningRequests $requests,private TeachingChanges $teachingChanges) { parent::__construct($auth,$q); }

    public function index(): void
    {
        $teacher=$this->user()['giao_vien_id'];
        $classes=$this->q->all('SELECT DISTINCT l.* FROM lop_hoc l JOIN phan_cong_giang_day p ON p.lop_hoc_id=l.id WHERE p.giao_vien_id=? ORDER BY l.id DESC',[$teacher]);
        $filters=$this->scheduleFilters($_GET);
        $class=$filters['class'] ?? '';
        $date=$filters['date'] ?? '';
        $lessons=$this->q->all("SELECT b.*,l.ten_lop,r.ten_phong FROM buoi_hoc b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
            JOIN lop_hoc l ON l.id=b.lop_hoc_id JOIN phong_hoc r ON r.id=b.phong_hoc_id
            WHERE p.giao_vien_id=? AND (?='' OR l.id=?) AND (?='' OR DATE(b.bat_dau_luc)=?) ORDER BY b.bat_dau_luc,b.id",
            [$teacher,$class,$class,$date,$date]);
        $groups=['today'=>['Hôm nay',[]],'upcoming'=>['Buổi sắp tới',[]],'past'=>['Buổi đã qua',[]]];
        $today=date('Y-m-d');
        foreach ($lessons as $lesson) {
            $day=substr($lesson['bat_dau_luc'],0,10);
            $key=($day===$today?'today':($day>$today?'upcoming':'past'));
            $groups[$key][1][]=$lesson;
        }
        $groups['past'][1]=array_reverse($groups['past'][1]);
        if ($date!=='') {
            $key=($date===$today?'today':($date>$today?'upcoming':'past'));
            $groups=[$key=>$groups[$key]];
        }
        $query=http_build_query($filters);
        $schedule=['classes'=>array_column($classes,'ten_lop','id'),'class'=>$class,'date'=>$date,'groups'=>$groups,
            'requestBase'=>'/teacher/teaching?'.($query===''?'':$query.'&')];
        $requestBlocks=[];
        if (isset($_GET['request'])) {
            $lessonId=\SongKEdu\QuanTriTaiKhoan\Core\Input::number($_GET['request'],'Buổi dạy');
            $this->attendance->owned($lessonId,$this->user());
            $requestBlocks[]=['title'=>'Báo nghỉ hoặc thay đổi lịch','popup'=>true,'showPopup'=>true,
                'forms'=>[$this->scheduleRequestFields($lessonId,$filters)]];
        }
        $requests=$this->q->all("SELECT y.*,m.het_han_luc FROM yeu_cau y LEFT JOIN dot_mo_lai m ON m.yeu_cau_id=y.id
            WHERE y.nguoi_gui_id=? AND y.loai IN ('MO_DIEM_DANH','MO_BANG_DIEM') ORDER BY y.id DESC",[$this->actor()]);
        $changes=$this->q->all("SELECT y.*,b.bat_dau_luc,l.ten_lop FROM yeu_cau y JOIN buoi_hoc b ON b.id=y.buoi_hoc_id
            JOIN lop_hoc l ON l.id=b.lop_hoc_id WHERE y.nguoi_gui_id=? AND y.loai='DOI_LICH_DAY' ORDER BY y.id DESC",[$this->actor()]);
        $this->page('Lớp và lịch dạy',[
            ['title'=>'Buổi dạy','schedule'=>$schedule],
            ...$requestBlocks,
            ['title'=>'Lớp được phân công','mobileRows'=>true,'headers'=>['Lớp','Trạng thái','Bài tập','Bảng điểm'],
                'rows'=>array_map(static fn ($c)=>[[$c['ten_lop'],'/teacher/classes/'.$c['id'].'/roster'],$c['trang_thai'],['Bài tập','/teacher/classes/'.$c['id'].'/assignments'],
                    (int)$c['gv_tong_hop_id']===(int)$teacher?['Bảng điểm','/teacher/grades/'.$c['id']]:null],$classes)],
            ['title'=>'Đề nghị lịch dạy đã gửi','headers'=>['Đề nghị','Lớp','Buổi gốc','Ngày gửi','Trạng thái','Kết quả','Phản hồi'],
                'rows'=>array_map(static function (array $request): array {
                    $payload=json_decode($request['noi_dung'],true,512,JSON_THROW_ON_ERROR);
                    return [TeachingChanges::TYPES[$payload['type']],$request['ten_lop'],$payload['original']['start'],
                        $request['tao_luc'],$request['trang_thai'],$payload['resolution'] ?? null,$request['phan_hoi']];
                },$changes)],
            ['title'=>'Yêu cầu mở lại đã gửi','headers'=>['Yêu cầu','Trạng thái','Ngày gửi','Hết quyền sửa','Phản hồi'],
                'rows'=>array_map(static fn ($r)=>[LearningRequests::KINDS[$r['loai']],$r['trang_thai'],$r['tao_luc'],$r['het_han_luc'],$r['phan_hoi']],$requests)],
        ]);
    }

    public function roster(int $id): void
    {
        $group=$this->assignedClass($id);
        $members=$this->enrollment->roster($id,date('Y-m-d'));
        $this->page($group['ten_lop'],[['title'=>'Danh sách học sinh','mobileRows'=>true,'headers'=>['Mã học sinh','Họ tên'],
            'rows'=>array_map(static fn($s)=>[$s['ma_hoc_sinh'],$s['ho_ten']],$members)]]);
    }

    private function assignedClass(int $id): array
    {
        return $this->q->row('SELECT l.* FROM lop_hoc l WHERE l.id=? AND EXISTS(
            SELECT 1 FROM phan_cong_giang_day p WHERE p.lop_hoc_id=l.id AND p.giao_vien_id=?)',[$id,$this->user()['giao_vien_id']]);
    }

    public function attendanceClass(int $id): void
    {
        $group=$this->assignedClass($id);
        $lessons=$this->q->all("SELECT b.* FROM buoi_hoc b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
            WHERE b.lop_hoc_id=? AND p.giao_vien_id=? ORDER BY
            CASE WHEN b.trang_thai='DA_HUY' THEN 5
                 WHEN b.bat_dau_luc<=NOW() AND DATE(b.bat_dau_luc)=CURDATE() THEN 0
                 WHEN EXISTS(SELECT 1 FROM v_dot_mo_lai_con_han v WHERE v.buoi_hoc_id=b.id AND v.nguoi_duoc_sua_id=?) THEN 1
                 WHEN b.bat_dau_luc>NOW() THEN 2 ELSE 3 END,
            CASE WHEN b.bat_dau_luc>NOW() THEN b.bat_dau_luc END ASC,b.bat_dau_luc DESC",
            [$id,$this->user()['giao_vien_id'],$this->actor()]);
        if (!$lessons) {
            $this->page($group['ten_lop'],[['text'=>'Bạn chưa được phân công buổi dạy nào của lớp này.','links'=>[['Chọn lớp khác','/teacher/attendance']]]]);
            return;
        }
        $choices=[];
        foreach ($lessons as $lesson) {
            $choices[$lesson['id']]=$lesson['bat_dau_luc'].' · '.($lesson['noi_dung'] ?: 'Buổi #'.$lesson['id'])
                .' · '.DisplayState::label($lesson['trang_thai']);
        }
        $selected=isset($_GET['lesson']) ? filter_var($_GET['lesson'],FILTER_VALIDATE_INT) : $lessons[0]['id'];
        if (!$selected || !isset($choices[$selected])) {
            throw new \SongKEdu\QuanTriTaiKhoan\Core\HttpException('Buổi dạy không thuộc lớp hoặc phân công này.',404);
        }
        $this->lessonPage((int)$selected,$choices);
    }

    public function attendanceIndex(): void
    {
        if (isset($_GET['class'])) {
            \SongKEdu\QuanTriTaiKhoan\Core\Response::redirect('/teacher/attendance/'.\SongKEdu\QuanTriTaiKhoan\Core\Input::number($_GET['class'],'Lớp'));
            return;
        }
        $classes=$this->q->all('SELECT DISTINCT l.id,l.ten_lop,l.trang_thai FROM lop_hoc l
            JOIN phan_cong_giang_day p ON p.lop_hoc_id=l.id WHERE p.giao_vien_id=? ORDER BY l.ten_lop',
            [$this->user()['giao_vien_id']]);
        $this->page('Điểm danh theo lớp',[['title'=>'Chọn lớp','headers'=>['Lớp','Trạng thái'],
            'rows'=>array_map(static fn($c)=>[[$c['ten_lop'],'/teacher/attendance/'.$c['id']],$c['trang_thai']],$classes)]]);
    }

    public function attendance(int $id): void
    {
        $this->lessonPage($id);
    }

    private function lessonPage(int $id,array $choices=[]): void
    {
        $b=$this->attendance->owned($id,$this->user());
        $group=$this->q->row('SELECT * FROM lop_hoc WHERE id=?',[$b['lop_hoc_id']]);
        $open=in_array($group['trang_thai'],['CHUAN_BI','DANG_HOC'],true);
        $roster=$this->enrollment->roster((int)$b['lop_hoc_id'],substr($b['bat_dau_luc'],0,10));
        $saved=array_column($this->q->all('SELECT * FROM diem_danh WHERE buoi_hoc_id=?',[$id]),null,'dang_ky_id');
        $path='/teacher/lessons/'.$id;
        $classPath='/teacher/attendance/'.$b['lop_hoc_id'];
        $blocks=[];
        $summary=($b['noi_dung'] ?: 'Buổi #'.$id).' · '.date('H:i · d/m/Y',strtotime($b['bat_dau_luc']));
        $editable=$open && $this->attendance->canWrite($b,$this->actor());
        $attendanceLabel=match (true) {
            $b['trang_thai']==='DA_HUY' => 'Đã hủy',
            $b['chot_diem_danh_luc']!==null => 'Đã chốt',
            !$open => 'Lớp đã đóng',
            $b['bat_dau_luc']>date('Y-m-d H:i:s') => 'Chưa đến giờ',
            $editable => 'Đang mở',
            default => 'Hết hạn',
        };
        if ($attendanceLabel==='Đã chốt') {
            $summary.="\n".($editable?'Bạn vẫn có thể cập nhật trong thời gian được phép.':'Thời gian chỉnh sửa đã kết thúc.');
        }
        $links=[['Chọn lớp khác','/teacher/attendance']];
        if ($editable) { $links[]=['Nhập CSV',$path.'/import']; }
        $blocks[]=['links'=>$links];
        if (count($choices)>1) {
            $blocks[]=['title'=>'Chọn buổi khác','popup'=>true,'forms'=>[['method'=>'get','action'=>$classPath,
                'fields'=>[['lesson','Buổi dạy của lớp','select',$id,$choices,true]],'buttons'=>[['Xem buổi']]]]];
        }
        if (!$editable) {
            $notice = match (true) {
                $b['trang_thai']==='DA_HUY' => 'Buổi đã hủy.',
                !$open => 'Lớp đã đóng.',
                $b['bat_dau_luc']>date('Y-m-d H:i:s') => 'Có thể điểm danh từ '.date('H:i · d/m/Y',strtotime($b['bat_dau_luc'])).' đến hết ngày học.',
                default => 'Đã hết hạn điểm danh.',
            };
            $summary.="\n".$notice;
            if ($open && $b['trang_thai']!=='DA_HUY' && substr($b['bat_dau_luc'],0,10)<date('Y-m-d')) {
                $blocks[]=$this->reopenForm($path.'/reopen');
            }
        }
        $blocks[]=['title'=>'Điểm danh','badge'=>$attendanceLabel,'text'=>$summary.($roster?'':"\nBuổi này không có học sinh phải tham gia."),
            'roll'=>['path'=>$path,'inClass'=>(bool)$choices,'students'=>$roster,'saved'=>$saved,'editable'=>$editable,
                'states'=>AttendanceService::STATES,'canFinish'=>date('Y-m-d H:i:s') >= $b['ket_thuc_luc']]];
        $this->page($choices?$group['ten_lop']:'Điểm danh buổi #'.$id,$blocks);
    }

    public function scheduleRequestForm(int $id): void
    {
        $lesson=$this->attendance->owned($id,$this->user());
        $this->page('Báo nghỉ hoặc thay đổi lịch',[
            ['text'=>date('H:i · d/m/Y',strtotime($lesson['bat_dau_luc'])),
                'links'=>[['Về lịch dạy','/teacher/teaching#buoi-day']],
                'forms'=>[$this->scheduleRequestFields($id)]],
        ]);
    }

    public function requestSchedule(int $id): void
    {
        $path='/teacher/lessons/'.$id.'/schedule-request';
        $success=$path;
        if (($_POST['from_schedule'] ?? '')==='1') {
            $filters=$this->scheduleFilters($_POST);
            $query=http_build_query($filters);
            $success='/teacher/teaching'.($query===''?'':'?'.$query).'#buoi-day';
            $path='/teacher/teaching?'.http_build_query($filters+['request'=>$id]).'#buoi-day';
        }
        $this->change(function () use ($id,$success): string {
            $this->teachingChanges->send($id,$this->user(),$_POST);
            return $success;
        },$path,'Đã gửi đề nghị cho giáo vụ.', 'schedule-request',['type','start','note']);
    }

    private function scheduleRequestFields(int $id, ?array $filters=null): array
    {
        $fields=[['type','Loại đề nghị','select',null,TeachingChanges::TYPES,true],
            ['start','Giờ bắt đầu đề xuất','datetime-local'],['note','Lý do','textarea',null,null,true]];
        if ($filters!==null) {
            $fields[]=['from_schedule','','hidden','1'];
            foreach ($filters as $key=>$value) {
                $fields[]=[$key,'','hidden',$value];
            }
        }
        return ['key'=>'schedule-request','action'=>'/teacher/lessons/'.$id.'/schedule-request',
            'fields'=>$fields,'buttons'=>[['Gửi giáo vụ']]];
    }

    private function scheduleFilters(array $input): array
    {
        $filters=[];
        $class=filter_var($input['class'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if ($class!==false) { $filters['class']=(string)$class; }
        $date=$input['date'] ?? '';
        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)
            && checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))) {
            $filters['date']=$date;
        }
        return $filters;
    }

    public function saveAttendance(int $id): void
    {
        $back='/teacher/lessons/'.$id;
        if (($_POST['in_class'] ?? '')==='1') {
            $lesson=$this->attendance->owned($id,$this->user());
            $back='/teacher/attendance/'.$lesson['lop_hoc_id'].'?lesson='.$id;
        }
        $message=($_POST['mode'] ?? '')==='finish' ? 'Đã chốt điểm danh và hoàn tất buổi học.' : 'Đã lưu điểm danh.';
        $this->change(fn ()=>$this->attendance->save($id,$this->user(),$_POST),$back,$message);
    }

    public function reopenAttendance(int $id): void
    {
        $lesson=$this->attendance->owned($id,$this->user());
        $back='/teacher/attendance/'.$lesson['lop_hoc_id'].'?lesson='.$id;
        $this->change(fn ()=>$this->requests->reopen('MO_DIEM_DANH',$id,$this->user(),$_POST),$back,'Đã gửi giáo vụ.');
    }

    public function grades(int $id): void
    {
        $class=$this->grades->owned($id,$this->user());
        $book=$this->grades->book($id);
        $path='/teacher/grades/'.$id;
        $open=in_array($class['trang_thai'],['CHUAN_BI','DANG_HOC'],true);
        $rows=$this->q->all('SELECT d.id,s.ho_ten,k.nghe,k.noi,k.doc,k.viet,k.nhan_xet
            FROM dang_ky_lop d JOIN hoc_sinh s ON s.id=d.hoc_sinh_id LEFT JOIN ket_qua_hoc_tap k ON k.dang_ky_id=d.id
            WHERE d.lop_hoc_id=? ORDER BY s.ho_ten',[$id]);
        $editable=$open && $this->grades->canWrite($book,$this->actor());
        $blocks=[['links'=>[['Về lớp và lịch dạy','/teacher/teaching']]],
            ['title'=>'Kết quả học tập','badge'=>DisplayState::label($book['trang_thai']),
                'text'=>$editable?'Nhập điểm từ 1 đến 9, tối đa một chữ số thập phân. Lưu nháp để tiếp tục chỉnh sửa.':null,
                'links'=>$editable?[['Nhập bảng điểm từ CSV',$path.'/import']]:[],
                'gradeTable'=>['path'=>$path,'rows'=>$rows,'skills'=>GradebookService::SKILLS,'editable'=>$editable]]];
        if (!$editable && $open && $book['trang_thai']!=='NHAP') {
            $blocks[]=$this->reopenForm($path.'/reopen');
        }
        $this->page('Bảng điểm · '.$class['ten_lop'],$blocks);
    }

    public function saveGrades(int $id): void
    {
        $message=($_POST['mode'] ?? '')==='publish'?'Đã công bố bảng điểm.':'Đã lưu bảng điểm nháp.';
        $this->change(fn ()=>$this->grades->save($id,$this->user(),$_POST),'/teacher/grades/'.$id,$message);
    }

    public function reopenGrades(int $id): void
    {
        $this->change(fn ()=>$this->requests->reopen('MO_BANG_DIEM',$id,$this->user(),$_POST),'/teacher/grades/'.$id,'Đã gửi giáo vụ.');
    }

    private function reopenForm(string $action): array
    {
        return ['title'=>'Yêu cầu mở lại','popup'=>true,'forms'=>[['action'=>$action,'fields'=>[['note','Lý do','textarea',null,null,true]],
            'buttons'=>[['Gửi giáo vụ']]]]];
    }
}
