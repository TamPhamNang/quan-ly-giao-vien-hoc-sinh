<span class="state"><?= $escape(match ($request['trang_thai']) {
    'CHO_XU_LY' => 'Chờ xử lý', 'DA_DUYET' => 'Đã duyệt', 'TU_CHOI' => 'Từ chối',
}) ?></span>
