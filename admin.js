/**
 * ==========================================================================
 * SONG KA EDU - ADMIN DASHBOARD & SECURITY ENGINE
 * Core Business Logic & Operational Standards:
 * 1. Account Lifecycle: Create, Lock, Unlock, Assign verified roles.
 * 2. Mandatory Business Profile Binding per Role.
 * 3. Separation of Duties: Tech Admin CANNOT edit grades, attendance, or class enrollments.
 * 4. Lock Account Policy: Only blocks login, never deletes user profiles or historical data.
 * 5. Re-verification Policy: Pre-request permission check & token revocation on lock/role change.
 * 6. Audit Logging: Full immutable trail of administrative actions.
 * 7. Operational Backup & Recovery: Integrity validation (SHA-256), step-by-step restore.
 * ==========================================================================
 */

// --------------------------------------------------------------------------
// INITIAL MOCK DATA
// --------------------------------------------------------------------------

// 1. Danh sách Hồ sơ nghiệp vụ (Profiles) của Trung tâm
const initialProfiles = [
    {
        id: "HS-GV-01",
        fullName: "ThS. David Miller",
        type: "TEACHER",
        typeName: "Giáo viên",
        details: "Chuyên ban IELTS 8.5, Chứng chỉ CELTA, 7 năm kinh nghiệm",
        email: "david.miller@songka.edu.vn",
        phone: "0912 345 678",
        linkedAccountId: "ACC-003",
        linkedUsername: "gv.david",
        status: "HOAT_DONG"
    },
    {
        id: "HS-GV-02",
        fullName: "Nguyễn Hương Lan",
        type: "TEACHER",
        typeName: "Giáo viên",
        details: "Chuyên ban TOEIC & Giao tiếp, TESOL 120h Quốc tế",
        email: "huonglan@songka.edu.vn",
        phone: "0903 888 999",
        linkedAccountId: "ACC-004",
        linkedUsername: "gv.huonglan",
        status: "HOAT_DONG"
    },
    {
        id: "HS-GV-03",
        fullName: "Trần Anh Tuấn",
        type: "TEACHER",
        typeName: "Giáo viên",
        details: "Chuyên ban IELTS Writing & Speaking, Cử nhân Sư phạm Anh",
        email: "anhtuan@songka.edu.vn",
        phone: "0977 112 233",
        linkedAccountId: null,
        linkedUsername: null,
        status: "CHO_GAN_TAI_KHOAN"
    },
    {
        id: "HS-GV-04",
        fullName: "Lê Hoàng Yến",
        type: "TEACHER",
        typeName: "Giáo viên",
        details: "Chuyên ban Tiếng Anh Thiếu Nhi (Young Learners), Cambridge TKT",
        email: "hoangyen@songka.edu.vn",
        phone: "0988 554 433",
        linkedAccountId: "ACC-005",
        linkedUsername: "gv.hoangyen",
        status: "HOAT_DONG"
    },
    {
        id: "HS-HV-01",
        fullName: "Lê Minh Trí",
        type: "STUDENT",
        typeName: "Học sinh",
        details: "Lớp: IELTS Fighter 6.5 - Khóa K24 | Điểm đầu vào: 5.5",
        email: "minhtri.le@student.songka.edu.vn",
        phone: "0934 112 233",
        linkedAccountId: "ACC-006",
        linkedUsername: "hs.minhtri",
        status: "HOAT_DONG"
    },
    {
        id: "HS-HV-02",
        fullName: "Phạm Thùy Dương",
        type: "STUDENT",
        typeName: "Học sinh",
        details: "Lớp: Giao tiếp Quốc tế Pro - K18 | Đã hoàn thành 8/12 tuần",
        email: "thuyduong.pham@student.songka.edu.vn",
        phone: "0945 667 889",
        linkedAccountId: "ACC-007",
        linkedUsername: "hs.thuyduong",
        status: "HOAT_DONG"
    },
    {
        id: "HS-HV-03",
        fullName: "Vũ Gia Bảo",
        type: "STUDENT",
        typeName: "Học sinh",
        details: "Lớp: Starter 1 - K25 | Học sinh tạm bảo lưu kỳ 1",
        email: "giabao.vu@student.songka.edu.vn",
        phone: "0918 998 776",
        linkedAccountId: "ACC-008",
        linkedUsername: "hs.giabao",
        status: "BAO_LUU_HO_SO"
    },
    {
        id: "HS-HV-04",
        fullName: "Đỗ Mai Khanh",
        type: "STUDENT",
        typeName: "Học sinh",
        details: "Lớp: IELTS Master 7.5+ - K22 | Hồ sơ đăng ký mới",
        email: "maikhanh.do@student.songka.edu.vn",
        phone: "0966 332 211",
        linkedAccountId: null,
        linkedUsername: null,
        status: "CHO_GAN_TAI_KHOAN"
    },
    {
        id: "HS-NV-01",
        fullName: "Trần Thanh Tâm",
        type: "STAFF",
        typeName: "Giáo vụ",
        details: "Phòng Quản lý Học vụ & Điều phối Lớp học",
        email: "thanhtam.gv@songka.edu.vn",
        phone: "0902 445 566",
        linkedAccountId: "ACC-002",
        linkedUsername: "staff.thanhtam",
        status: "HOAT_DONG"
    },
    {
        id: "HS-NV-02",
        fullName: "Nguyễn Đức Hùng",
        type: "STAFF",
        typeName: "Giáo vụ",
        details: "Phòng Khảo thí & Tiếp nhận Khiếu nại Điểm số",
        email: "duchung.kt@songka.edu.vn",
        phone: "0915 223 344",
        linkedAccountId: "ACC-009",
        linkedUsername: "staff.duchung",
        status: "HOAT_DONG"
    },
    {
        id: "HS-IT-01",
        fullName: "Nguyễn Văn Quản Trị",
        type: "ADMIN",
        typeName: "Quản trị viên Kỹ thuật",
        details: "Ban Hạ tầng Công nghệ & Bảo mật Hệ thống SKE",
        email: "it.admin@songka.edu.vn",
        phone: "0909 001 002",
        linkedAccountId: "ACC-001",
        linkedUsername: "it.admin",
        status: "HOAT_DONG"
    },
    {
        id: "HS-IT-02",
        fullName: "Lê Hồng Sơn (Kỹ thuật viên)",
        type: "ADMIN",
        typeName: "Quản trị viên Kỹ thuật",
        details: "Bộ phận Sao lưu, Giám sát Mạng & Phục hồi Sự cố",
        email: "hongson.it@songka.edu.vn",
        phone: "0909 003 004",
        linkedAccountId: "ACC-010",
        linkedUsername: "it.hongson",
        status: "HOAT_DONG"
    }
];

// 2. Danh sách Tài khoản (Accounts)
let accounts = [
    {
        id: "ACC-001",
        username: "it.admin",
        fullName: "Nguyễn Văn Quản Trị",
        email: "it.admin@songka.edu.vn",
        role: "admin",
        roleTitle: "Quản trị viên",
        profileId: "HS-IT-01",
        profileName: "Ban Hạ tầng CNTT",
        status: "ACTIVE", // ACTIVE | LOCKED
        lockReason: null,
        lockDate: null,
        reverifyStatus: "VERIFIED", // VERIFIED | PENDING_CHECK
        lastLogin: "14/11/2026 08:30:12",
        authDoc: "QĐ Bổ nhiệm Trưởng nhóm IT 2024"
    },
    {
        id: "ACC-002",
        username: "staff.thanhtam",
        fullName: "Trần Thanh Tâm",
        email: "thanhtam.gv@songka.edu.vn",
        role: "staff",
        roleTitle: "Giáo vụ",
        profileId: "HS-NV-01",
        profileName: "Phòng Quản lý Học vụ",
        status: "ACTIVE",
        lockReason: null,
        lockDate: null,
        reverifyStatus: "VERIFIED",
        lastLogin: "14/11/2026 08:10:45",
        authDoc: "QĐ Tiếp nhận Nhân sự GV-2025/03"
    },
    {
        id: "ACC-003",
        username: "gv.david",
        fullName: "ThS. David Miller",
        email: "david.miller@songka.edu.vn",
        role: "teacher",
        roleTitle: "Giáo viên",
        profileId: "HS-GV-01",
        profileName: "GV IELTS 8.5 (CELTA)",
        status: "ACTIVE",
        lockReason: null,
        lockDate: null,
        reverifyStatus: "VERIFIED",
        lastLogin: "14/11/2026 07:45:00",
        authDoc: "HĐ Giảng dạy Quốc tế Số 8812/2025"
    },
    {
        id: "ACC-004",
        username: "gv.huonglan",
        fullName: "Nguyễn Hương Lan",
        email: "huonglan@songka.edu.vn",
        role: "teacher",
        roleTitle: "Giáo viên",
        profileId: "HS-GV-02",
        profileName: "GV TOEIC & Giao tiếp (TESOL)",
        status: "LOCKED",
        lockReason: "Tạm ngưng công tác theo đơn cá nhân - Bảo lưu hồ sơ giảng dạy",
        lockDate: "13/11/2026 16:30",
        reverifyStatus: "PENDING_CHECK",
        lastLogin: "10/11/2026 15:20:11",
        authDoc: "Đơn xin tạm nghỉ việc phép cá nhân"
    },
    {
        id: "ACC-005",
        username: "gv.hoangyen",
        fullName: "Lê Hoàng Yến",
        email: "hoangyen@songka.edu.vn",
        role: "teacher",
        roleTitle: "Giáo viên",
        profileId: "HS-GV-04",
        profileName: "GV Young Learners (TKT)",
        status: "ACTIVE",
        lockReason: null,
        lockDate: null,
        reverifyStatus: "VERIFIED",
        lastLogin: "13/11/2026 18:22:40",
        authDoc: "HĐ Giảng dạy SKE-YL-2025/11"
    },
    {
        id: "ACC-006",
        username: "hs.minhtri",
        fullName: "Lê Minh Trí",
        email: "minhtri.le@student.songka.edu.vn",
        role: "student",
        roleTitle: "Học sinh",
        profileId: "HS-HV-01",
        profileName: "Học sinh Lớp IELTS Fighter K24",
        status: "ACTIVE",
        lockReason: null,
        lockDate: null,
        reverifyStatus: "VERIFIED",
        lastLogin: "13/11/2026 21:10:05",
        authDoc: "Phiếu Nhập học Khóa K24"
    },
    {
        id: "ACC-007",
        username: "hs.thuyduong",
        fullName: "Phạm Thùy Dương",
        email: "thuyduong.pham@student.songka.edu.vn",
        role: "student",
        roleTitle: "Học sinh",
        profileId: "HS-HV-02",
        profileName: "Học sinh Lớp Giao tiếp Pro K18",
        status: "ACTIVE",
        lockReason: null,
        lockDate: null,
        reverifyStatus: "VERIFIED",
        lastLogin: "14/11/2026 07:12:30",
        authDoc: "Phiếu Nhập học Khóa K18"
    },
    {
        id: "ACC-008",
        username: "hs.giabao",
        fullName: "Vũ Gia Bảo",
        email: "giabao.vu@student.songka.edu.vn",
        role: "student",
        roleTitle: "Học sinh",
        profileId: "HS-HV-03",
        profileName: "Học sinh Lớp Starter 1 K25",
        status: "LOCKED",
        lockReason: "Bảo lưu khóa học 03 tháng theo đơn phụ huynh - Giữ nguyên kết quả học tập",
        lockDate: "12/11/2026 09:15",
        reverifyStatus: "PENDING_CHECK",
        lastLogin: "05/11/2026 19:40:00",
        authDoc: "Đơn Bảo lưu Khóa học BL-2026/11"
    },
    {
        id: "ACC-009",
        username: "staff.duchung",
        fullName: "Nguyễn Đức Hùng",
        email: "duchung.kt@songka.edu.vn",
        role: "staff",
        roleTitle: "Giáo vụ",
        profileId: "HS-NV-02",
        profileName: "Phòng Khảo thí & Tiếp nhận Điểm",
        status: "ACTIVE",
        lockReason: null,
        lockDate: null,
        reverifyStatus: "VERIFIED",
        lastLogin: "14/11/2026 08:00:10",
        authDoc: "QĐ Bổ nhiệm Chuyên viên Khảo thí"
    },
    {
        id: "ACC-010",
        username: "it.hongson",
        fullName: "Lê Hồng Sơn",
        email: "hongson.it@songka.edu.vn",
        role: "admin",
        roleTitle: "Quản trị viên",
        profileId: "HS-IT-02",
        profileName: "Bộ phận Sao lưu & Giám sát SKE",
        status: "ACTIVE",
        lockReason: null,
        lockDate: null,
        reverifyStatus: "VERIFIED",
        lastLogin: "14/11/2026 06:30:00",
        authDoc: "HĐ Chuyên viên Kỹ thuật SKE"
    }
];

// 3. Danh sách Nhật ký Kiểm tra An ninh & Vận hành (Audit Logs)
let auditLogs = [
    {
        id: "LOG-2026-092",
        timestamp: "14/11/2026 08:30:15",
        actor: "it.admin (IP: 192.168.1.100)",
        actionType: "LOGIN_SUCCESS",
        actionTitle: "Đăng nhập Quản trị viên thành công",
        targetUser: "it.admin",
        targetProfile: "HS-IT-01",
        severity: "INFO",
        details: "Đăng nhập vào Portal Quản trị với vai trò 'admin'. Phiên hợp lệ.",
        payload: { role: "admin", profileId: "HS-IT-01", ip: "192.168.1.100", mfa: true }
    },
    {
        id: "LOG-2026-091",
        timestamp: "14/11/2026 02:00:04",
        actor: "SYSTEM_DAEMON (Cron)",
        actionType: "BACKUP_CREATE",
        actionTitle: "Sao lưu cơ sở dữ liệu định kỳ tự động",
        targetUser: "DATABASE_ALL",
        targetProfile: "TOÀN_BỘ_HỆ_THỐNG",
        severity: "INFO",
        details: "Tạo snapshot tự động: snapshot_daily_20261114_0200.enc (Dung lượng: 312 MB). Checksum SHA-256 đã khớp.",
        payload: { snapshot: "snapshot_daily_20261114_0200.enc", sizeMB: 312, checksum: "8f4e2b10a9c8e7631d5b..." }
    },
    {
        id: "LOG-2026-090",
        timestamp: "13/11/2026 16:30:22",
        actor: "it.admin (IP: 192.168.1.100)",
        actionType: "ACCOUNT_LOCK",
        actionTitle: "Khóa quyền truy cập tài khoản (Bảo lưu hồ sơ)",
        targetUser: "gv.huonglan",
        targetProfile: "HS-GV-02 (Nguyễn Hương Lan)",
        severity: "WARNING",
        details: "Khóa truy cập do tạm ngưng công tác. Thu hồi token phiên ngay lập tức. Toàn bộ hồ sơ giáo viên & lịch sử giảng dạy được bảo lưu nguyên vẹn.",
        payload: { reason: "Tạm ngưng công tác", preserveData: true, tokensRevoked: 2 }
    },
    {
        id: "LOG-2026-089",
        timestamp: "13/11/2026 14:15:10",
        actor: "it.admin (IP: 192.168.1.100)",
        actionType: "REVERIFY_PERMS",
        actionTitle: "Kiểm tra lại quyền hạn tài khoản",
        targetUser: "staff.thanhtam",
        targetProfile: "HS-NV-01",
        severity: "INFO",
        details: "Đã rà soát ma trận IAM policy và xác thực trạng thái token trước yêu cầu giao việc mới.",
        payload: { checkResult: "VALID", role: "staff", permissionsCount: 14 }
    },
    {
        id: "LOG-2026-088",
        timestamp: "12/11/2026 09:15:44",
        actor: "it.admin (IP: 192.168.1.100)",
        actionType: "ACCOUNT_LOCK",
        actionTitle: "Khóa quyền truy cập tài khoản (Bảo lưu học tập)",
        targetUser: "hs.giabao",
        targetProfile: "HS-HV-03 (Vũ Gia Bảo)",
        severity: "WARNING",
        details: "Học sinh bảo lưu 03 tháng. Chặn đăng nhập nhưng giữ nguyên 100% hồ sơ học bạ và điểm các kỳ trước.",
        payload: { reason: "Bảo lưu theo đơn", preserveGrades: true }
    },
    {
        id: "LOG-2026-087",
        timestamp: "11/11/2026 10:05:00",
        actor: "it.admin (IP: 192.168.1.100)",
        actionType: "ROLE_CHANGE",
        actionTitle: "Thay đổi vai trò & Thu hồi phiên cũ",
        targetUser: "staff.duchung",
        targetProfile: "HS-NV-02",
        severity: "SECURITY",
        details: "Điều chỉnh nhiệm vụ: Gán vai trò Giáo vụ Khảo thí theo QĐ bổ nhiệm. Hủy toàn bộ token cũ, kích hoạt kiểm tra lại quyền bắt buộc.",
        payload: { newRole: "staff", decisionDoc: "QĐ-NS-2026/08", reauthRequired: true }
    }
];

// 4. Danh sách Bản sao lưu (Backup Snapshots)
let backupSnapshots = [
    {
        id: "SNP-001",
        fileName: "snapshot_daily_20261114_0200.enc",
        scope: "FULL",
        scopeName: "Sao lưu toàn diện (Full DB & Files)",
        size: "312.4 MB",
        createdAt: "14/11/2026 02:00:00",
        checksumSha256: "8f4e2b10a9c8e7631d5b3c4a21e6f990ba823c14d9e0345678abcdef01234567",
        integrity: "VERIFIED",
        storageLocation: "Encrypted Cloud Vault (AES-256)"
    },
    {
        id: "SNP-002",
        fileName: "snapshot_daily_20261113_0200.enc",
        scope: "FULL",
        scopeName: "Sao lưu toàn diện (Full DB & Files)",
        size: "310.8 MB",
        createdAt: "13/11/2026 02:00:00",
        checksumSha256: "7c12d4a90b8f654321fedcba0987654321abcdef0123456789abcdef01234567",
        integrity: "VERIFIED",
        storageLocation: "Encrypted Cloud Vault (AES-256)"
    },
    {
        id: "SNP-003",
        fileName: "snapshot_academic_20261112_1700.enc",
        scope: "ACADEMIC_ONLY",
        scopeName: "Cơ sở dữ liệu Học vụ & Điểm số",
        size: "94.2 MB",
        createdAt: "12/11/2026 17:00:00",
        checksumSha256: "6a5b4c3d2e1f0987654321abcdef0123456789abcdef0123456789abcdef0123",
        integrity: "VERIFIED",
        storageLocation: "Local On-Premises SAN"
    },
    {
        id: "SNP-004",
        fileName: "snapshot_security_audit_20261110.enc",
        scope: "SECURITY_LOGS",
        scopeName: "Nhật ký an ninh & Phân quyền IAM",
        size: "42.6 MB",
        createdAt: "10/11/2026 23:59:00",
        checksumSha256: "5e4d3c2b1a0f9876543210fedcba9876543210abcdef0123456789abcdef0123",
        integrity: "VERIFIED",
        storageLocation: "Immutable WORM Storage"
    }
];

// --------------------------------------------------------------------------
// DOM CONTENT LOADED INITIALIZATION
// --------------------------------------------------------------------------
document.addEventListener("DOMContentLoaded", () => {
    initNavigation();
    initMobileSidebar();
    renderAll();
    setupQuickActions();
});

// --------------------------------------------------------------------------
// NAVIGATION & TAB MANAGEMENT
// --------------------------------------------------------------------------
function initNavigation() {
    const navItems = document.querySelectorAll(".sidebar-nav .nav-item");
    navItems.forEach(item => {
        item.addEventListener("click", (e) => {
            e.preventDefault();
            const tabId = item.getAttribute("data-tab");
            switchTab(tabId);
        });
    });

    // Handle initial hash if present
    const currentHash = window.location.hash.replace("#", "");
    if (currentHash && document.getElementById(`tab-${currentHash}`)) {
        switchTab(currentHash);
    }
}

function switchTab(tabId) {
    // Update active nav item
    document.querySelectorAll(".sidebar-nav .nav-item").forEach(el => {
        if (el.getAttribute("data-tab") === tabId) {
            el.classList.add("active");
        } else {
            el.classList.remove("active");
        }
    });

    // Update tab panes
    document.querySelectorAll(".tab-pane").forEach(pane => {
        pane.classList.remove("active");
    });
    const targetPane = document.getElementById(`tab-${tabId}`);
    if (targetPane) {
        targetPane.classList.add("active");
    }

    // Update Breadcrumb
    const titles = {
        "overview": "Tổng quan hệ thống",
        "accounts": "Quản lý tài khoản & Phân quyền",
        "profiles": "Hồ sơ nghiệp vụ gắn kèm",
        "rbac": "Ma trận phân quyền (RBAC)",
        "audit-logs": "Nhật ký hệ thống (Audit Logs)",
        "backup": "Sao lưu & Phục hồi vận hành",
        "policies": "Chính sách & An toàn dữ liệu"
    };
    const breadcrumb = document.getElementById("currentBreadcrumbTitle");
    if (breadcrumb && titles[tabId]) {
        breadcrumb.textContent = titles[tabId];
    }

    // Close mobile sidebar if open
    const sidebar = document.querySelector(".sidebar");
    if (sidebar) sidebar.classList.remove("mobile-open");

    // Scroll to top
    window.scrollTo({ top: 0, behavior: "smooth" });
}

function initMobileSidebar() {
    const toggleBtn = document.getElementById("mobileSidebarToggle");
    const sidebar = document.querySelector(".sidebar");
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener("click", () => {
            sidebar.classList.toggle("mobile-open");
        });
    }
}

function setupQuickActions() {
    const btnQuickBackup = document.getElementById("btnQuickBackup");
    if (btnQuickBackup) {
        btnQuickBackup.addEventListener("click", () => {
            openManualBackupModal();
        });
    }
}

// --------------------------------------------------------------------------
// RENDER FUNCTIONS
// --------------------------------------------------------------------------
function renderAll() {
    renderStats();
    renderRecentLogs();
    renderAccountsTable();
    renderProfilesTable();
    renderAuditLogsTable();
    renderBackupsTable();
}

function renderStats() {
    const totalAccounts = accounts.length;
    const activeAccounts = accounts.filter(a => a.status === "ACTIVE").length;
    const lockedAccounts = accounts.filter(a => a.status === "LOCKED").length;

    const elTotal = document.getElementById("stat-total-accounts");
    const elActive = document.getElementById("stat-active-accounts");
    const elLocked = document.getElementById("stat-locked-accounts");
    const elBadge = document.getElementById("total-accounts-badge");

    if (elTotal) elTotal.textContent = totalAccounts;
    if (elActive) elActive.textContent = activeAccounts;
    if (elLocked) elLocked.textContent = lockedAccounts;
    if (elBadge) elBadge.textContent = totalAccounts;

    const elBackupBadge = document.getElementById("backup-count-badge");
    if (elBackupBadge) elBackupBadge.textContent = `${backupSnapshots.length} Bản sao lưu khả dụng`;
}

// --------------------------------------------------------------------------
// TAB 1: RECENT LOGS SNIPPET
// --------------------------------------------------------------------------
function renderRecentLogs() {
    const tbody = document.getElementById("recent-logs-tbody");
    if (!tbody) return;

    const recent = auditLogs.slice(0, 4);
    tbody.innerHTML = recent.map(log => `
        <tr>
            <td class="font-mono" style="font-size: 12px;">${log.timestamp}</td>
            <td><strong>${escapeHtml(log.actor)}</strong></td>
            <td>
                <span class="badge ${getSeverityBadgeClass(log.severity)}">
                    ${escapeHtml(log.actionTitle)}
                </span>
            </td>
            <td><span class="font-mono">${escapeHtml(log.targetUser)}</span></td>
            <td>
                <span class="text-success"><i class="fa-solid fa-circle-check"></i> Đã kiểm tra quyền</span>
            </td>
            <td>
                <button class="btn btn-xs btn-outline" onclick="openLogDetail('${log.id}')">
                    <i class="fa-solid fa-magnifying-glass"></i> Chi tiết
                </button>
            </td>
        </tr>
    `).join("");
}

// --------------------------------------------------------------------------
// TAB 2: QUẢN LÝ TÀI KHOẢN (ACCOUNTS MANAGEMENT)
// --------------------------------------------------------------------------
function renderAccountsTable() {
    const tbody = document.getElementById("accountsTableBody");
    if (!tbody) return;

    const searchKeyword = (document.getElementById("accountSearchInput")?.value || "").toLowerCase().trim();
    const roleFilter = document.getElementById("roleFilterSelect")?.value || "ALL";
    const statusFilter = document.getElementById("statusFilterSelect")?.value || "ALL";

    const filtered = accounts.filter(acc => {
        const matchSearch = acc.username.toLowerCase().includes(searchKeyword) ||
                            acc.fullName.toLowerCase().includes(searchKeyword) ||
                            acc.email.toLowerCase().includes(searchKeyword) ||
                            acc.profileId.toLowerCase().includes(searchKeyword);
        const matchRole = roleFilter === "ALL" || acc.role === roleFilter;
        const matchStatus = statusFilter === "ALL" || acc.status === statusFilter;
        return matchSearch && matchRole && matchStatus;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center" style="padding: 30px; color: #94a3b8;">Không tìm thấy tài khoản phù hợp với điều kiện lọc</td></tr>`;
        return;
    }

    tbody.innerHTML = filtered.map(acc => {
        const isLocked = acc.status === "LOCKED";
        const roleBadge = getRolePill(acc.role, acc.roleTitle);
        const statusBadge = isLocked 
            ? `<span class="badge badge-danger" title="Khóa chỉ ngăn đăng nhập, dữ liệu được bảo lưu tuyệt đối"><i class="fa-solid fa-lock"></i> Đã khóa (Bảo lưu dữ liệu)</span>`
            : `<span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Đang hoạt động</span>`;

        const reverifyBadge = acc.reverifyStatus === "VERIFIED"
            ? `<span class="verified-badge"><i class="fa-solid fa-shield-check"></i> Đã xác thực</span>`
            : `<span class="pending-verify-badge" onclick="triggerReverifySingle('${acc.id}')" title="Bấm để kiểm tra lại quyền ngay"><i class="fa-solid fa-arrows-rotate"></i> Cần kiểm tra lại</span>`;

        return `
            <tr>
                <td>
                    <div class="font-bold" style="color: #0f172a;">${escapeHtml(acc.username)}</div>
                    <div class="font-mono text-muted" style="font-size: 11px;">ID: ${acc.id}</div>
                </td>
                <td>
                    <div><strong>${escapeHtml(acc.fullName)}</strong></div>
                    <div class="text-muted" style="font-size: 12px;">${escapeHtml(acc.email)}</div>
                </td>
                <td>${roleBadge}</td>
                <td>
                    <div class="font-bold text-red" style="font-size: 12.5px;">${escapeHtml(acc.profileId)}</div>
                    <div class="text-muted" style="font-size: 11.5px;">${escapeHtml(acc.profileName)}</div>
                </td>
                <td>${statusBadge}</td>
                <td>${reverifyBadge}</td>
                <td>
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        ${isLocked 
                            ? `<button class="btn btn-xs btn-success" onclick="openUnlockAccountModal('${acc.id}')" title="Mở khóa tài khoản">
                                    <i class="fa-solid fa-lock-open"></i> Mở khóa
                               </button>`
                            : `<button class="btn btn-xs btn-danger" onclick="openLockAccountModal('${acc.id}')" title="Khóa quyền truy cập (Bảo lưu dữ liệu)">
                                    <i class="fa-solid fa-lock"></i> Khóa
                               </button>`
                        }
                        <button class="btn btn-xs btn-outline" onclick="openChangeRoleModal('${acc.id}')" title="Gán vai trò theo nhiệm vụ mới">
                            <i class="fa-solid fa-user-pen"></i> Đổi vai trò
                        </button>
                        <button class="btn btn-xs btn-outline" onclick="triggerReverifySingle('${acc.id}')" title="Kiểm tra lại quyền (Re-verify token)">
                            <i class="fa-solid fa-arrows-rotate"></i> Kiểm tra quyền
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join("");
}

function handleAccountFilter() {
    renderAccountsTable();
}

// --------------------------------------------------------------------------
// TAB 3: HỒ SƠ NGHIỆP VỤ (PROFILES LIST)
// --------------------------------------------------------------------------
function renderProfilesTable() {
    const tbody = document.getElementById("profilesTableBody");
    if (!tbody) return;

    const filterType = document.getElementById("profileFilterSelect")?.value || "ALL";

    const filtered = initialProfiles.filter(p => {
        return filterType === "ALL" || p.type === filterType;
    });

    tbody.innerHTML = filtered.map(p => {
        const isLinked = !!p.linkedUsername;
        const linkBadge = isLinked
            ? `<span class="badge badge-success"><i class="fa-solid fa-link"></i> ${escapeHtml(p.linkedUsername)} (${p.linkedAccountId})</span>`
            : `<span class="badge badge-warning"><i class="fa-solid fa-link-slash"></i> Chưa gắn tài khoản</span>`;

        return `
            <tr>
                <td><span class="font-mono font-bold text-red">${p.id}</span></td>
                <td>
                    <strong>${escapeHtml(p.fullName)}</strong>
                    <div class="text-muted" style="font-size: 11.5px;">${escapeHtml(p.email)} | ${escapeHtml(p.phone)}</div>
                </td>
                <td><span class="role-pill ${getProfileTypePillClass(p.type)}">${escapeHtml(p.typeName)}</span></td>
                <td style="max-width: 300px;">${escapeHtml(p.details)}</td>
                <td>${linkBadge}</td>
                <td>
                    <span class="badge badge-neutral">${p.status === "HOAT_DONG" ? "Hoạt động" : p.status === "BAO_LUU_HO_SO" ? "Bảo lưu hồ sơ" : "Chờ cấp tài khoản"}</span>
                </td>
            </tr>
        `;
    }).join("");
}

// --------------------------------------------------------------------------
// TAB 5: AUDIT LOGS TABLE
// --------------------------------------------------------------------------
function renderAuditLogsTable() {
    const tbody = document.getElementById("auditLogsTableBody");
    if (!tbody) return;

    const keyword = (document.getElementById("logSearchInput")?.value || "").toLowerCase().trim();
    const actionFilter = document.getElementById("logActionFilter")?.value || "ALL";
    const severityFilter = document.getElementById("logSeverityFilter")?.value || "ALL";

    const filtered = auditLogs.filter(log => {
        const matchSearch = log.id.toLowerCase().includes(keyword) ||
                            log.actor.toLowerCase().includes(keyword) ||
                            log.targetUser.toLowerCase().includes(keyword) ||
                            log.details.toLowerCase().includes(keyword);
        const matchAction = actionFilter === "ALL" || log.actionType === actionFilter;
        const matchSeverity = severityFilter === "ALL" || log.severity === severityFilter;
        return matchSearch && matchAction && matchSeverity;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center" style="padding: 30px; color: #94a3b8;">Không tìm thấy bản ghi nhật ký nào</td></tr>`;
        return;
    }

    tbody.innerHTML = filtered.map(log => `
        <tr>
            <td>
                <div class="font-mono font-bold">${log.id}</div>
                <div class="text-muted" style="font-size: 11.5px;">${log.timestamp}</div>
            </td>
            <td><strong>${escapeHtml(log.actor)}</strong></td>
            <td>
                <span class="badge ${getSeverityBadgeClass(log.severity)}">
                    ${escapeHtml(log.actionTitle)}
                </span>
            </td>
            <td><span class="font-mono">${escapeHtml(log.targetUser)}</span></td>
            <td><span class="text-muted" style="font-size: 12px;">${escapeHtml(log.targetProfile)}</span></td>
            <td style="max-width: 280px; font-size: 12px;">
                ${escapeHtml(log.details)}
            </td>
            <td>
                <button class="btn btn-xs btn-outline" onclick="openLogDetail('${log.id}')">
                    <i class="fa-solid fa-code"></i> JSON
                </button>
            </td>
        </tr>
    `).join("");
}

function handleLogFilter() {
    renderAuditLogsTable();
}

function clearFilterLogs() {
    if (document.getElementById("logSearchInput")) document.getElementById("logSearchInput").value = "";
    if (document.getElementById("logActionFilter")) document.getElementById("logActionFilter").value = "ALL";
    if (document.getElementById("logSeverityFilter")) document.getElementById("logSeverityFilter").value = "ALL";
    renderAuditLogsTable();
    showToast("info", "Làm mới nhật ký", "Dữ liệu nhật ký hệ thống đã được đồng bộ lại.");
}

// --------------------------------------------------------------------------
// TAB 6: BACKUP SNAPSHOTS TABLE
// --------------------------------------------------------------------------
function renderBackupsTable() {
    const tbody = document.getElementById("backupsTableBody");
    if (!tbody) return;

    tbody.innerHTML = backupSnapshots.map(snp => `
        <tr>
            <td>
                <div class="font-mono font-bold" style="color: #991b1b;"><i class="fa-solid fa-file-shield"></i> ${escapeHtml(snp.fileName)}</div>
                <div class="text-muted" style="font-size: 11px;">Mã: ${snp.id} | ${escapeHtml(snp.storageLocation)}</div>
            </td>
            <td><span class="badge badge-info">${escapeHtml(snp.scopeName)}</span></td>
            <td><strong>${snp.size}</strong></td>
            <td class="font-mono" style="font-size: 12px;">${snp.createdAt}</td>
            <td>
                <span class="font-mono text-muted" style="font-size: 11px;" title="${snp.checksumSha256}">
                    ${snp.checksumSha256.substring(0, 18)}...
                </span>
            </td>
            <td>
                <span class="text-success"><i class="fa-solid fa-circle-check"></i> Toàn vẹn 100%</span>
            </td>
            <td>
                <div style="display: flex; gap: 6px;">
                    <button class="btn btn-xs btn-outline" onclick="downloadBackupSnapshot('${snp.id}')" title="Tải về tệp mã hóa">
                        <i class="fa-solid fa-download"></i> Tải về
                    </button>
                    <button class="btn btn-xs btn-danger" onclick="openRestoreBackupModal('${snp.id}')" title="Quy trình phục hồi khẩn cấp">
                        <i class="fa-solid fa-rotate-left"></i> Phục hồi
                    </button>
                </div>
            </td>
        </tr>
    `).join("");
}

// --------------------------------------------------------------------------
// MODAL 1: TẠO TÀI KHOẢN MỚI (CREATE ACCOUNT)
// --------------------------------------------------------------------------
function openCreateAccountModal() {
    document.getElementById("createAccountForm")?.reset();
    handleNewRoleChange();
    openModal("modalCreateAccount");
}

function handleNewRoleChange() {
    const roleSelect = document.getElementById("newRoleSelect");
    const profileSelect = document.getElementById("newProfileSelect");
    const profileLabel = document.getElementById("profileSelectLabel");
    if (!roleSelect || !profileSelect) return;

    const selectedRole = roleSelect.value;
    profileSelect.innerHTML = "";

    if (!selectedRole) {
        profileSelect.innerHTML = `<option value="" disabled selected>-- Vui lòng chọn vai trò trước --</option>`;
        return;
    }

    let targetType = "";
    if (selectedRole === "teacher") {
        targetType = "TEACHER";
        profileLabel.textContent = "Liên kết Hồ sơ Giáo viên (Bắt buộc):";
    } else if (selectedRole === "student") {
        targetType = "STUDENT";
        profileLabel.textContent = "Liên kết Hồ sơ Học sinh (Bắt buộc):";
    } else if (selectedRole === "staff") {
        targetType = "STAFF";
        profileLabel.textContent = "Liên kết Hồ sơ Nhân sự Giáo vụ (Bắt buộc):";
    } else if (selectedRole === "admin") {
        targetType = "ADMIN";
        profileLabel.textContent = "Liên kết Hồ sơ Kỹ thuật IT (Bắt buộc):";
    }

    // Lọc các hồ sơ phù hợp
    const availableProfiles = initialProfiles.filter(p => p.type === targetType);

    if (availableProfiles.length === 0) {
        profileSelect.innerHTML = `<option value="" disabled selected>Chưa có hồ sơ trống loại này. Vui lòng thêm hồ sơ nghiệp vụ trước!</option>`;
        return;
    }

    profileSelect.innerHTML = `<option value="" disabled selected>-- Chọn hồ sơ ${selectedRole.toUpperCase()} tương ứng --</option>` +
        availableProfiles.map(p => {
            const linkedNote = p.linkedUsername ? ` (Đang liên kết: ${p.linkedUsername})` : " (Chưa liên kết)";
            return `<option value="${p.id}">${p.id} - ${p.fullName} - ${p.details}${linkedNote}</option>`;
        }).join("");
}

function handleCreateAccountSubmit(e) {
    e.preventDefault();

    const username = document.getElementById("newUsername").value.trim().toLowerCase();
    const fullName = document.getElementById("newFullName").value.trim();
    const email = document.getElementById("newEmail").value.trim().toLowerCase();
    const role = document.getElementById("newRoleSelect").value;
    const profileId = document.getElementById("newProfileSelect").value;
    const authDoc = document.getElementById("newAuthDoc").value.trim();

    // Kiểm tra trùng username
    if (accounts.some(a => a.username === username)) {
        showToast("danger", "Lỗi tạo tài khoản", `Tên đăng nhập "${username}" đã tồn tại trên hệ thống.`);
        return;
    }

    // Tìm hồ sơ
    const matchedProfile = initialProfiles.find(p => p.id === profileId);
    if (!matchedProfile) {
        showToast("danger", "Ràng buộc không hợp lệ", "Tài khoản bắt buộc phải được gắn đúng một hồ sơ nghiệp vụ đã xác thực.");
        return;
    }

    const newAccId = `ACC-${String(accounts.length + 1).padStart(3, "0")}`;
    const roleTitles = {
        "admin": "Quản trị viên",
        "staff": "Giáo vụ",
        "teacher": "Giáo viên",
        "student": "Học sinh"
    };

    const newAccount = {
        id: newAccId,
        username: username,
        fullName: fullName,
        email: email,
        role: role,
        roleTitle: roleTitles[role],
        profileId: matchedProfile.id,
        profileName: `${matchedProfile.fullName} (${matchedProfile.details})`,
        status: "ACTIVE",
        lockReason: null,
        lockDate: null,
        reverifyStatus: "VERIFIED",
        lastLogin: "Chưa đăng nhập",
        authDoc: authDoc
    };

    // Update profile link
    matchedProfile.linkedAccountId = newAccId;
    matchedProfile.linkedUsername = username;
    matchedProfile.status = "HOAT_DONG";

    accounts.unshift(newAccount);

    // Ghi Audit Log
    addAuditLog({
        actionType: "ACCOUNT_CREATE",
        actionTitle: "Tạo tài khoản & Gắn hồ sơ nghiệp vụ",
        actor: "it.admin (IP: 192.168.1.100)",
        targetUser: username,
        targetProfile: `${matchedProfile.id} (${matchedProfile.fullName})`,
        severity: "INFO",
        details: `Tạo tài khoản mới '${username}' vai trò '${roleTitles[role]}', gắn hồ sơ '${matchedProfile.id}', căn cứ: ${authDoc}`,
        payload: { accountId: newAccId, username, role, profileId, authDoc }
    });

    closeModal("modalCreateAccount");
    renderAll();
    showToast("success", "Tạo tài khoản thành công", `Tài khoản ${username} đã được cấp phát và gắn thành công với hồ sơ ${matchedProfile.id}.`);
}

function generateRandomPassword() {
    const chars = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%";
    let pass = "";
    for (let i = 0; i < 12; i++) {
        pass += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    const input = document.getElementById("newPassword");
    if (input) input.value = pass;
    showToast("info", "Mật khẩu ngẫu nhiên", "Đã tạo mật khẩu khởi tạo an toàn.");
}

// --------------------------------------------------------------------------
// MODAL 2: KHÓA TÀI KHOẢN (LOCK ACCOUNT - CHỈ NGĂN ĐĂNG NHẬP, BẢO LƯU DỮ LIỆU)
// --------------------------------------------------------------------------
function openLockAccountModal(accountId) {
    const acc = accounts.find(a => a.id === accountId);
    if (!acc) return;

    document.getElementById("lockTargetAccountId").value = acc.id;
    document.getElementById("lockTargetUsername").textContent = acc.username;
    document.getElementById("lockTargetFullName").textContent = `${acc.fullName} (${acc.email})`;
    document.getElementById("lockTargetRoleBadge").textContent = acc.roleTitle;
    document.getElementById("lockReasonSelect").value = "";
    document.getElementById("lockReasonDetail").value = "";

    openModal("modalLockAccount");
}

function handleLockAccountSubmit(e) {
    e.preventDefault();

    const accountId = document.getElementById("lockTargetAccountId").value;
    const reasonSelect = document.getElementById("lockReasonSelect").value;
    const reasonDetail = document.getElementById("lockReasonDetail").value.trim();

    const acc = accounts.find(a => a.id === accountId);
    if (!acc) return;

    const fullReason = `${reasonSelect}: ${reasonDetail}`;

    // Cập nhật trạng thái
    acc.status = "LOCKED";
    acc.lockReason = fullReason;
    acc.lockDate = formatCurrentDate();
    acc.reverifyStatus = "PENDING_CHECK"; // Yêu cầu kiểm tra lại trước yêu cầu tiếp theo

    // Thu hồi phiên & ghi Audit Log
    addAuditLog({
        actionType: "ACCOUNT_LOCK",
        actionTitle: "Khóa tài khoản (Bảo lưu hồ sơ người dùng)",
        actor: "it.admin (IP: 192.168.1.100)",
        targetUser: acc.username,
        targetProfile: acc.profileId,
        severity: "WARNING",
        details: `Khóa tài khoản '${acc.username}'. Thu hồi mọi token phiên đăng nhập. Toàn bộ hồ sơ & kết quả học vụ được bảo lưu nguyên vẹn. Lý do: ${fullReason}`,
        payload: {
            accountId: acc.id,
            reason: fullReason,
            sessionsRevoked: true,
            historicalDataPreserved: true,
            gradesPreserved: true
        }
    });

    closeModal("modalLockAccount");
    renderAll();
    showToast("warning", "Đã khóa tài khoản thành công", `Tài khoản ${acc.username} đã bị chặn truy cập. Toàn bộ hồ sơ nghiệp vụ và điểm số vẫn được bảo lưu an toàn 100%.`);
}

// --------------------------------------------------------------------------
// MODAL 3: MỞ KHÓA TÀI KHOẢN (UNLOCK ACCOUNT)
// --------------------------------------------------------------------------
function openUnlockAccountModal(accountId) {
    const acc = accounts.find(a => a.id === accountId);
    if (!acc) return;

    document.getElementById("unlockTargetAccountId").value = acc.id;
    document.getElementById("unlockTargetUsername").textContent = acc.username;
    document.getElementById("unlockTargetFullName").textContent = `${acc.fullName} (${acc.email})`;
    document.getElementById("unlockReason").value = "";

    openModal("modalUnlockAccount");
}

function handleUnlockAccountSubmit(e) {
    e.preventDefault();

    const accountId = document.getElementById("unlockTargetAccountId").value;
    const unlockReason = document.getElementById("unlockReason").value.trim();

    const acc = accounts.find(a => a.id === accountId);
    if (!acc) return;

    acc.status = "ACTIVE";
    acc.lockReason = null;
    acc.lockDate = null;
    acc.reverifyStatus = "VERIFIED";

    addAuditLog({
        actionType: "ACCOUNT_UNLOCK",
        actionTitle: "Mở khóa truy cập tài khoản",
        actor: "it.admin (IP: 192.168.1.100)",
        targetUser: acc.username,
        targetProfile: acc.profileId,
        severity: "INFO",
        details: `Mở khóa tài khoản '${acc.username}'. Kích hoạt lại quyền truy cập theo vai trò '${acc.roleTitle}'. Căn cứ: ${unlockReason}`,
        payload: { accountId: acc.id, unlockReason }
    });

    closeModal("modalUnlockAccount");
    renderAll();
    showToast("success", "Đã mở khóa tài khoản", `Tài khoản ${acc.username} đã được kích hoạt trở lại.`);
}

// --------------------------------------------------------------------------
// MODAL 4: ĐỔI VAI TRÒ & GÁN LẠI HỒ SƠ (CHANGE ROLE BY CONFIRMED DUTY)
// --------------------------------------------------------------------------
function openChangeRoleModal(accountId) {
    const acc = accounts.find(a => a.id === accountId);
    if (!acc) return;

    document.getElementById("changeRoleAccountId").value = acc.id;
    document.getElementById("changeRoleUsername").textContent = acc.username;
    document.getElementById("changeRoleFullName").textContent = `${acc.fullName} (${acc.email})`;
    document.getElementById("currentRoleBadge").textContent = acc.roleTitle;
    document.getElementById("newRoleToAssign").value = acc.role;
    document.getElementById("roleChangeDecision").value = "";

    handleChangeRoleSelectChange();
    openModal("modalChangeRole");
}

function handleChangeRoleSelectChange() {
    const newRole = document.getElementById("newRoleToAssign").value;
    const profileSelect = document.getElementById("changeRoleProfileSelect");
    if (!profileSelect) return;

    let targetType = "";
    if (newRole === "teacher") targetType = "TEACHER";
    else if (newRole === "student") targetType = "STUDENT";
    else if (newRole === "staff") targetType = "STAFF";
    else if (newRole === "admin") targetType = "ADMIN";

    const available = initialProfiles.filter(p => p.type === targetType);
    profileSelect.innerHTML = available.map(p => {
        return `<option value="${p.id}">${p.id} - ${p.fullName} (${p.details})</option>`;
    }).join("");
}

function handleChangeRoleSubmit(e) {
    e.preventDefault();

    const accountId = document.getElementById("changeRoleAccountId").value;
    const newRole = document.getElementById("newRoleToAssign").value;
    const newProfileId = document.getElementById("changeRoleProfileSelect").value;
    const decisionDoc = document.getElementById("roleChangeDecision").value.trim();

    const acc = accounts.find(a => a.id === accountId);
    if (!acc) return;

    const matchedProfile = initialProfiles.find(p => p.id === newProfileId);
    if (!matchedProfile) {
        showToast("danger", "Lỗi gán hồ sơ", "Hồ sơ nghiệp vụ không tồn tại.");
        return;
    }

    const oldRoleTitle = acc.roleTitle;
    const roleTitles = {
        "admin": "Quản trị viên",
        "staff": "Giáo vụ",
        "teacher": "Giáo viên",
        "student": "Học sinh"
    };

    acc.role = newRole;
    acc.roleTitle = roleTitles[newRole];
    acc.profileId = matchedProfile.id;
    acc.profileName = `${matchedProfile.fullName} (${matchedProfile.details})`;
    acc.authDoc = decisionDoc;
    // Bắt buộc thu hồi phiên cũ và yêu cầu kiểm tra lại quyền
    acc.reverifyStatus = "PENDING_CHECK";

    addAuditLog({
        actionType: "ROLE_CHANGE",
        actionTitle: "Thay đổi vai trò & Thu hồi token phiên cũ",
        actor: "it.admin (IP: 192.168.1.100)",
        targetUser: acc.username,
        targetProfile: matchedProfile.id,
        severity: "SECURITY",
        details: `Đổi vai trò '${oldRoleTitle}' -> '${acc.roleTitle}' theo văn bản '${decisionDoc}'. Thu hồi toàn bộ quyền cũ, buộc kiểm tra lại trước yêu cầu tiếp theo.`,
        payload: {
            accountId: acc.id,
            oldRole: oldRoleTitle,
            newRole: acc.roleTitle,
            profileId: matchedProfile.id,
            decisionDoc,
            revokeActiveSessions: true
        }
    });

    closeModal("modalChangeRole");
    renderAll();
    showToast("warning", "Cập nhật vai trò thành công", `Đã gán vai trò ${acc.roleTitle} cho ${acc.username}. Phiên làm việc cũ đã bị thu hồi để kiểm tra lại quyền.`);
}

// --------------------------------------------------------------------------
// RE-VERIFY PERMISSIONS MECHANISM (KIỂM TRA LẠI QUYỀN HẠN)
// --------------------------------------------------------------------------
function triggerReverifySingle(accountId) {
    const acc = accounts.find(a => a.id === accountId);
    if (!acc) return;

    acc.reverifyStatus = "VERIFIED";

    addAuditLog({
        actionType: "REVERIFY_PERMS",
        actionTitle: "Kiểm tra lại quyền hạn (IAM Re-verification)",
        actor: "it.admin (IP: 192.168.1.100)",
        targetUser: acc.username,
        targetProfile: acc.profileId,
        severity: "INFO",
        details: `Quản trị viên đã xác thực lại quyền hạn tài khoản '${acc.username}' khớp chính sách RBAC trung tâm. Trạng thái phiên: Hợp lệ.`,
        payload: { accountId: acc.id, status: "OK", timestamp: new Date().toISOString() }
    });

    renderAll();
    showToast("success", "Kiểm tra quyền thành công", `Tài khoản ${acc.username} đã được xác thực toàn vẹn quyền.`);
}

function triggerReverifyAll() {
    accounts.forEach(a => {
        a.reverifyStatus = "VERIFIED";
    });

    addAuditLog({
        actionType: "REVERIFY_PERMS",
        actionTitle: "Quét & Kiểm tra toàn bộ quyền hệ thống",
        actor: "it.admin (IP: 192.168.1.100)",
        targetUser: "ALL_USERS",
        targetProfile: "HỆ THỐNG",
        severity: "INFO",
        details: `Đã hoàn tất quét và đồng bộ lại chính sách quyền hạn cho toàn bộ ${accounts.length} tài khoản người dùng.`,
        payload: { totalChecked: accounts.length, valid: true }
    });

    renderAll();
    showToast("success", "Quét toàn hệ thống thành công", `Đã xác thực và chuẩn hóa quyền cho toàn bộ ${accounts.length} tài khoản.`);
}

// --------------------------------------------------------------------------
// MODAL 5: SAO LƯU THỦ CÔNG (MANUAL BACKUP)
// --------------------------------------------------------------------------
function openManualBackupModal() {
    document.getElementById("manualBackupForm")?.reset();
    const progressZone = document.getElementById("backupProgressZone");
    if (progressZone) progressZone.style.display = "none";
    const btnStart = document.getElementById("btnStartBackup");
    if (btnStart) btnStart.disabled = false;
    openModal("modalManualBackup");
}

function handleManualBackupSubmit(e) {
    e.preventDefault();

    const scope = document.getElementById("backupScopeSelect").value;
    const desc = document.getElementById("backupDescription").value.trim();

    const progressZone = document.getElementById("backupProgressZone");
    const progressBar = document.getElementById("backupProgressBar");
    const progressPercent = document.getElementById("backupProgressPercent");
    const progressStatus = document.getElementById("backupProgressStatus");
    const btnStart = document.getElementById("btnStartBackup");
    const btnCancel = document.getElementById("btnCancelBackup");

    if (progressZone) progressZone.style.display = "block";
    if (btnStart) btnStart.disabled = true;
    if (btnCancel) btnCancel.disabled = true;

    let currentPercent = 10;
    const interval = setInterval(() => {
        currentPercent += 20;
        if (progressBar) progressBar.style.width = `${currentPercent}%`;
        if (progressPercent) progressPercent.textContent = `${currentPercent}%`;

        if (currentPercent === 30) {
            progressStatus.textContent = "Đang trích xuất cấu trúc cơ sở dữ liệu và bảng học vụ...";
        } else if (currentPercent === 70) {
            progressStatus.textContent = "Đang nén mã hóa AES-256 và tính toán mã Checksum SHA-256...";
        } else if (currentPercent >= 100) {
            clearInterval(interval);
            finishManualBackup(scope, desc);
        }
    }, 300);
}

function finishManualBackup(scope, desc) {
    const scopeNames = {
        "FULL": "Sao lưu toàn diện (Full DB & Files)",
        "ACADEMIC_ONLY": "Cơ sở dữ liệu Học vụ & Điểm số",
        "SECURITY_LOGS": "Nhật ký an ninh & Cấu hình IAM"
    };

    const timestampCode = formatTimestampCode();
    const newFileName = `snapshot_${scope.toLowerCase()}_${timestampCode}.enc`;
    const randomSha = generateRandomSha256();

    const newSnapshot = {
        id: `SNP-${String(backupSnapshots.length + 1).padStart(3, "0")}`,
        fileName: newFileName,
        scope: scope,
        scopeName: scopeNames[scope],
        size: scope === "FULL" ? "324.5 MB" : scope === "ACADEMIC_ONLY" ? "98.1 MB" : "44.0 MB",
        createdAt: formatCurrentDate(),
        checksumSha256: randomSha,
        integrity: "VERIFIED",
        storageLocation: "Encrypted Cloud Vault (AES-256)"
    };

    backupSnapshots.unshift(newSnapshot);

    // Update last backup metric
    const elLastBackup = document.getElementById("stat-last-backup");
    if (elLastBackup) elLastBackup.textContent = "Vừa xong";

    addAuditLog({
        actionType: "BACKUP_CREATE",
        actionTitle: "Khởi tạo bản sao lưu thủ công",
        actor: "it.admin (IP: 192.168.1.100)",
        targetUser: "BACKUP_VAULT",
        targetProfile: scopeNames[scope],
        severity: "INFO",
        details: `Đã hoàn tất tạo bản sao lưu '${newFileName}'. SHA-256: ${randomSha.substring(0, 20)}... Mô tả: ${desc}`,
        payload: { fileName: newFileName, sha256: randomSha, scope, desc }
    });

    closeModal("modalManualBackup");
    renderAll();
    showToast("success", "Sao lưu thành công", `Tệp snapshot ${newFileName} đã được lưu trữ an toàn trong kho mã hóa.`);
}

function downloadBackupSnapshot(snapshotId) {
    const snp = backupSnapshots.find(s => s.id === snapshotId);
    if (!snp) return;

    showToast("info", "Đang tải bản sao lưu", `Đang chuẩn bị gói dữ liệu mã hóa ${snp.fileName} để tải về...`);
}

// --------------------------------------------------------------------------
// MODAL 6: PHỤC HỒI DỮ LIỆU AN TOÀN (SAFE RESTORE WORKFLOW)
// --------------------------------------------------------------------------
function openRestoreBackupModal(snapshotId) {
    const snp = backupSnapshots.find(s => s.id === snapshotId);
    if (!snp) return;

    document.getElementById("restoreSnapshotId").value = snp.id;
    document.getElementById("restoreSnapshotName").textContent = snp.fileName;
    document.getElementById("restoreSnapshotDate").textContent = snp.createdAt;
    document.getElementById("restoreSnapshotSha").textContent = snp.checksumSha256;
    document.getElementById("restoreConfirmCode").value = "";
    document.getElementById("adminAuthPassword").value = "";

    openModal("modalRestoreBackup");
}

function handleRestoreBackupSubmit(e) {
    e.preventDefault();

    const snapshotId = document.getElementById("restoreSnapshotId").value;
    const confirmCode = document.getElementById("restoreConfirmCode").value.trim();
    const adminPassword = document.getElementById("adminAuthPassword").value;

    if (confirmCode !== "XAC-NHAN-PHUC-HOI") {
        showToast("danger", "Sai mã xác nhận", "Vui lòng nhập chính xác chuỗi: XAC-NHAN-PHUC-HOI");
        return;
    }

    if (!adminPassword) {
        showToast("danger", "Yêu cầu mật khẩu", "Vui lòng nhập mật khẩu quản trị viên để chứng thực phục hồi.");
        return;
    }

    const snp = backupSnapshots.find(s => s.id === snapshotId);
    if (!snp) return;

    // Toàn bộ tài khoản chuyển sang trạng thái cần kiểm tra lại quyền
    accounts.forEach(a => {
        a.reverifyStatus = "PENDING_CHECK";
    });

    addAuditLog({
        actionType: "BACKUP_RESTORE",
        actionTitle: "Phục hồi cơ sở dữ liệu sự cố (Disaster Recovery)",
        actor: "it.admin (IP: 192.168.1.100)",
        targetUser: "ALL_USERS",
        targetProfile: "DATABASE_ROLLBACK",
        severity: "SECURITY",
        details: `THỰC HIỆN ROLLBACK HỆ THỐNG về tệp '${snp.fileName}'. Mã Checksum SHA-256 đã kiểm chứng khớp 100%. Toàn bộ phiên người dùng đã bị cưỡng chế thu hồi để bảo vệ an toàn.`,
        payload: {
            snapshotId: snp.id,
            fileName: snp.fileName,
            sha256: snp.checksumSha256,
            sessionsRevokedAll: true
        }
    });

    closeModal("modalRestoreBackup");
    renderAll();
    showToast("warning", "Đã phục hồi dữ liệu thành công", `Hệ thống đã rollback về thời điểm bản chụp ${snp.fileName}. Mọi phiên làm việc đã được thu hồi an toàn.`);
}

// --------------------------------------------------------------------------
// MODAL 7: XEM CHI TIẾT NHẬT KÝ (AUDIT LOG INSPECTOR)
// --------------------------------------------------------------------------
function openLogDetail(logId) {
    const log = auditLogs.find(l => l.id === logId);
    if (!log) return;

    document.getElementById("logDetailId").textContent = log.id;
    document.getElementById("logDetailTime").textContent = log.timestamp;
    document.getElementById("logDetailActor").textContent = log.actor;
    document.getElementById("logDetailAction").textContent = log.actionTitle;
    document.getElementById("logDetailTarget").textContent = log.targetUser;
    document.getElementById("logDetailProfile").textContent = log.targetProfile;
    document.getElementById("logDetailPayload").textContent = JSON.stringify(log.payload, null, 2);

    openModal("modalLogDetail");
}

// --------------------------------------------------------------------------
// EXPORT AUDIT LOGS (CSV & JSON)
// --------------------------------------------------------------------------
function exportAuditLogsCSV() {
    let csv = "\uFEFFMã Log,Thời gian,Tác nhân,Hành vi,Tài khoản đích,Hồ sơ liên đới,Cấp độ,Chi tiết\n";
    auditLogs.forEach(l => {
        const cleanDetails = l.details.replace(/"/g, '""');
        csv += `"${l.id}","${l.timestamp}","${l.actor}","${l.actionTitle}","${l.targetUser}","${l.targetProfile}","${l.severity}","${cleanDetails}"\n`;
    });

    const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.setAttribute("href", url);
    link.setAttribute("download", `songka_audit_logs_${formatTimestampCode()}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    showToast("success", "Đã xuất CSV", "Tệp nhật ký kiểm tra hệ thống đã được tải về máy của bạn.");
}

function exportAuditLogsJSON() {
    const jsonStr = JSON.stringify(auditLogs, null, 2);
    const blob = new Blob([jsonStr], { type: "application/json;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.setAttribute("href", url);
    link.setAttribute("download", `songka_audit_logs_${formatTimestampCode()}.json`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    showToast("success", "Đã xuất JSON", "Tệp nhật ký cấu trúc JSON đã được tải về.");
}

// --------------------------------------------------------------------------
// HELPER FUNCTIONS & UTILITIES
// --------------------------------------------------------------------------
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.classList.add("show");
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.classList.remove("show");
}

// Close modal when clicking outside
window.addEventListener("click", (e) => {
    if (e.target.classList.contains("modal-backdrop")) {
        e.target.classList.remove("show");
    }
});

function addAuditLog(logObj) {
    const newLogId = `LOG-2026-${String(auditLogs.length + 93).padStart(3, "0")}`;
    const newLog = {
        id: newLogId,
        timestamp: formatCurrentDate(),
        ...logObj
    };
    auditLogs.unshift(newLog);
}

function getRolePill(role, roleTitle) {
    const classes = {
        "admin": "role-admin",
        "staff": "role-staff",
        "teacher": "role-teacher",
        "student": "role-student"
    };
    const icons = {
        "admin": '<i class="fa-solid fa-shield"></i>',
        "staff": '<i class="fa-solid fa-clipboard-user"></i>',
        "teacher": '<i class="fa-solid fa-chalkboard-user"></i>',
        "student": '<i class="fa-solid fa-graduation-cap"></i>'
    };
    return `<span class="role-pill ${classes[role] || 'role-staff'}">${icons[role] || ''} ${escapeHtml(roleTitle)}</span>`;
}

function getProfileTypePillClass(type) {
    switch (type) {
        case "TEACHER": return "role-teacher";
        case "STUDENT": return "role-student";
        case "STAFF": return "role-staff";
        case "ADMIN": return "role-admin";
        default: return "role-staff";
    }
}

function getSeverityBadgeClass(severity) {
    switch (severity) {
        case "INFO": return "badge-info";
        case "WARNING": return "badge-warning";
        case "SECURITY": return "badge-danger";
        default: return "badge-neutral";
    }
}

function showToast(type, title, msg) {
    const container = document.getElementById("toastContainer");
    if (!container) return;

    const toast = document.createElement("div");
    toast.className = `toast toast-${type}`;

    let iconHtml = '<i class="fa-solid fa-circle-info"></i>';
    if (type === "success") iconHtml = '<i class="fa-solid fa-circle-check"></i>';
    else if (type === "warning") iconHtml = '<i class="fa-solid fa-triangle-exclamation"></i>';
    else if (type === "danger") iconHtml = '<i class="fa-solid fa-circle-exclamation"></i>';

    toast.innerHTML = `
        <div class="toast-icon">${iconHtml}</div>
        <div class="toast-content">
            <div class="toast-title">${escapeHtml(title)}</div>
            <div class="toast-msg">${escapeHtml(msg)}</div>
        </div>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add("toast-hide");
        setTimeout(() => toast.remove(), 250);
    }, 4500);
}

function escapeHtml(str) {
    if (!str) return "";
    return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function formatCurrentDate() {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, "0");
    const d = pad(now.getDate());
    const m = pad(now.getMonth() + 1);
    const y = now.getFullYear();
    const h = pad(now.getHours());
    const min = pad(now.getMinutes());
    const s = pad(now.getSeconds());
    return `${d}/${m}/${y} ${h}:${min}:${s}`;
}

function formatTimestampCode() {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, "0");
    return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}`;
}

function generateRandomSha256() {
    const hex = "0123456789abcdef";
    let hash = "";
    for (let i = 0; i < 64; i++) {
        hash += hex.charAt(Math.floor(Math.random() * hex.length));
    }
    return hash;
}
