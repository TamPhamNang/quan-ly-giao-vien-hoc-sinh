<?php use SongKEdu\QuanTriTaiKhoan\Middleware\Csrf; ?>
<div class="container-card">
    <section class="hero-section" aria-labelledby="hero-title">
        <p class="hero-badge">Cổng giáo dục</p>
        <h1 class="hero-title" id="hero-title">Không gian học tập<span>SongKEdu.</span></h1>
        <p class="hero-desc">Kết nối giáo viên và học sinh trong một không gian học tập thân thiện.</p>
        <div class="illustration-box">
            <svg viewBox="0 0 500 280" role="img" aria-labelledby="classroom-title classroom-desc" xmlns="http://www.w3.org/2000/svg">
                <title id="classroom-title">Lớp học trực tuyến SongKEdu</title>
                <desc id="classroom-desc">Cô Mai dạy học qua laptop, học sinh ngồi quanh bàn với sách và quả địa cầu.</desc>
                <rect x="30" y="225" width="440" height="14" rx="7" fill="#e6a88e"/><path d="M45 239h410v25H45z" fill="#c9846b"/>
                <rect x="145" y="95" width="210" height="122" rx="10" fill="#4a2528" stroke="#f8d7da" stroke-width="3"/><rect x="155" y="105" width="190" height="102" rx="4" fill="#fff5f6"/><path d="M125 217h250l10 8H115z" fill="#d1d5db"/>
                <circle cx="250" cy="142" r="20" fill="#ffd6c2"/><path d="M230 140q0-20 20-16 20-4 20 16-20-13-40 0" fill="#2b1214"/><circle cx="243" cy="143" r="5" fill="none" stroke="#2b1214" stroke-width="1.5"/><circle cx="257" cy="143" r="5" fill="none" stroke="#2b1214" stroke-width="1.5"/><path d="M222 207q0-37 28-37t28 37" fill="#c84b59"/>
                <rect x="78" y="133" width="112" height="30" rx="15" fill="#fff"/><text x="88" y="152" fill="#2b1214" font-family="sans-serif" font-size="11">Chào cô Mai!</text>
                <rect x="292" y="111" width="98" height="24" rx="12" fill="#dcfce7"/><circle cx="305" cy="123" r="4" fill="#16a34a"/><text x="314" y="127" fill="#15803d" font-family="sans-serif" font-size="10" font-weight="700">Đang diễn ra</text>
                <circle cx="95" cy="182" r="16" fill="#ffd6c2"/><path d="M79 180q0-20 32 0v5H79z" fill="#2b1214"/><path d="M75 225q0-27 20-27t20 27" fill="#f472b6"/><circle cx="405" cy="182" r="16" fill="#ffd6c2"/><path d="M389 179q0-20 32 0v5h-32z" fill="#2b1214"/><path d="M385 225q0-27 20-27t20 27" fill="#fb923c"/>
                <path d="M210 215l40 5 40-5v10l-40 4-40-4z" fill="#fff"/><path d="M250 220v9" stroke="#9ca3af" stroke-width="1.5"/>
                <g transform="translate(65 65) rotate(-12)"><path d="M0 0h24v30H0z" fill="#fff"/><path d="M24 0h24v30H24z" fill="#f3f4f6"/><path d="M5 8h13M5 14h13M29 8h13M29 14h13" stroke="#9e2a3b" stroke-width="2"/></g>
                <g transform="translate(205 55)" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round"><path d="M2 10q11-12 22 0M6 15q7-8 14 0"/><circle cx="13" cy="20" r="1.5" fill="#fff"/></g>
                <text x="345" y="75" fill="#f4b8be" font-family="sans-serif" font-size="18" font-weight="700" transform="rotate(12 345 75)">ABC</text>
                <g transform="translate(405 75)"><circle cx="18" cy="18" r="15" fill="#60a5fa" stroke="#fff" stroke-width="2"/><path d="M10 12q9-6 5 8t9 2" stroke="#4ade80" stroke-width="4" stroke-linecap="round"/></g>
                <path d="m445 140 4 8 8 1-6 5 2 8-8-5-7 5 2-8-7-5 9-1z" fill="#fbbf24"/>
            </svg>
        </div>
    </section>

    <section class="login-card" aria-labelledby="login-title">
        <span class="form-icon-badge"><?= $icon('book-open') ?></span>
        <h2 class="form-title" id="login-title">Đăng nhập</h2>
        <p class="form-subtitle">Sử dụng tài khoản được cấp để truy cập không gian của bạn.</p>
        <?php if ($error): ?><p class="alert alert-error" role="alert"><?= $escape($error) ?></p><?php endif ?>
        <?php if (is_string($flash)): ?><p class="alert alert-success" role="status"><?= $escape($flash) ?></p><?php endif ?>

        <form method="POST" action="/login">
            <input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>">
            <div class="form-group">
                <label class="form-label" for="username">Tên đăng nhập</label>
                <div class="input-wrapper">
                    <span class="input-icon-left" aria-hidden="true"><?= $icon('user-round') ?></span>
                    <input class="form-input" type="text" id="username" name="username" placeholder="Nhập tên đăng nhập" value="<?= $escape($username) ?>" maxlength="50" autocomplete="username" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Mật khẩu</label>
                <div class="input-wrapper">
                    <span class="input-icon-left" aria-hidden="true"><?= $icon('lock-keyhole') ?></span>
                    <input class="form-input" type="password" id="password" name="password" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                    <span class="input-icon-right" aria-hidden="true"><?= $icon('eye') ?></span>
                </div>
            </div>
            <button type="submit" class="btn-submit"><span>Đăng nhập</span><?= $icon('arrow-right') ?></button>
        </form>

        <div class="form-footer">
            <details class="support-details">
                <summary class="support-link"><span class="support-left"><?= $icon('circle-help') ?><span>Cần hỗ trợ đăng nhập?</span></span><?= $icon('chevron-right') ?></summary>
                <p>Học sinh và giáo viên có thể liên hệ giáo vụ để kiểm tra yêu cầu cấp tài khoản. Nếu quên mật khẩu hoặc tài khoản bị khóa, hãy liên hệ quản trị viên.</p>
            </details>
        </div>
    </section>
</div>
