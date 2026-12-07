<form class="schedule-filters" action="/teacher/teaching#buoi-day" method="get">
    <label>Lớp<select name="class"><option value="">Tất cả lớp</option>
        <?php foreach ($schedule['classes'] as $id=>$name): ?>
            <option value="<?= $escape($id) ?>" <?= (string)$id===$schedule['class']?'selected':'' ?>><?= $escape($name) ?></option>
        <?php endforeach ?>
    </select></label>
    <label>Ngày<input type="date" name="date" value="<?= $escape($schedule['date']) ?>"></label>
    <div class="actions"><button type="submit">Lọc lịch</button>
        <?php if ($schedule['class'] || $schedule['date']): ?><a href="/teacher/teaching#buoi-day">Bỏ lọc</a><?php endif ?>
    </div>
</form>
<?php foreach ($schedule['groups'] as $key=>[$heading,$lessons]): ?>
    <?php if ($key==='past' && !$schedule['date']): ?>
    <details class="schedule-history"><summary><?= $escape($heading) ?> · <?= count($lessons) ?> buổi</summary>
    <?php else: ?><div class="schedule-group"><h3><?= $escape($heading) ?></h3><?php endif ?>
    <?php if (!$lessons): ?><p class="empty-state">Không có buổi dạy trong mục này.</p><?php else: ?>
    <ul class="lesson-list">
        <?php foreach ($lessons as $lesson):
            $start=strtotime($lesson['bat_dau_luc']);
            $end=strtotime($lesson['ket_thuc_luc']);
            $path='/teacher/lessons/'.$lesson['id'];
        ?>
        <li class="lesson-line">
            <div class="lesson-time"><strong><?= date('H:i',$start) ?> – <?= date('H:i',$end) ?></strong>
                <time datetime="<?= date('Y-m-d',$start) ?>"><?= date('d/m/Y',$start) ?></time>
            </div>
            <div class="lesson-meta"><strong><?= $escape($lesson['ten_lop']) ?></strong>
                <span><?= $escape($lesson['ten_phong']) ?><?= $lesson['noi_dung'] ? ' · '.$escape($lesson['noi_dung']) : '' ?></span>
                <?php if ($lesson['trang_thai']!=='DA_LEN_LICH'): ?><span class="state"><?= $escape(\SongKEdu\GiaoVienHocSinh\Shared\DisplayState::label($lesson['trang_thai'])) ?></span><?php endif ?>
            </div>
            <div class="actions">
                <a href="<?= $escape($path.'/materials') ?>">Học liệu</a>
                <?php if ($lesson['trang_thai']==='DA_LEN_LICH' && $start>time()): ?>
                <a href="<?= $escape($schedule['requestBase'].http_build_query(['request'=>$lesson['id']]).'#buoi-day') ?>">Đề nghị đổi lịch</a>
                <?php endif ?>
            </div>
        </li>
        <?php endforeach ?>
    </ul>
    <?php endif ?>
    <?= $key==='past' && !$schedule['date'] ? '</details>' : '</div>' ?>
<?php endforeach ?>