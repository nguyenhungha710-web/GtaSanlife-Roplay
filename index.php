<?php
// =========================================================================
// PHẦN 1: API BACKEND ĐỒNG BỘ DỮ LIỆU THẬT (DÙNG CHUNG CHO WEB & LAUNCHER)
// Launcher gọi trực tiếp vào: https://domain-cua-ban.com/index.php?get_stats=1
// =========================================================================
if (isset($_GET['get_stats'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');

    // 1. CẤU HÌNH SERVER GAME SA-MP / OPEN.MP
    $server_ip   = "play.gtasanliferp.vn"; // Hoặc điền thẳng IP số VPS của bạn
    $server_port = 7777;

    // 2. CẤU HÌNH DATABASE MYSQL CỦA GAMEMODE
    $db_host = "localhost";
    $db_user = "root";
    $db_pass = "";
    $db_name = "gtasan_rp"; // Đổi thành tên database của bạn

    // Query UDP lấy số người online & đo Ping thật từ server game
    $status = 'offline';
    $online = 0;
    $max    = 500;
    $ping   = 0;

    $resolved_ip = filter_var($server_ip, FILTER_VALIDATE_IP) ? $server_ip : gethostbyname($server_ip);
    $socket = @fsockopen("udp://" . $resolved_ip, $server_port, $errno, $errstr, 1);

    if ($socket) {
        stream_set_timeout($socket, 1);
        $ipParts = explode('.', $resolved_ip);
        if (count($ipParts) === 4) {
            $packet = 'SAMP'
                . chr($ipParts[0]) . chr($ipParts[1]) . chr($ipParts[2]) . chr($ipParts[3])
                . chr($server_port & 0xFF) . chr(($server_port >> 8) & 0xFF)
                . 'i';

            $start = microtime(true);
            fwrite($socket, $packet);
            $response = fread($socket, 2048);
            $calc_ping = round((microtime(true) - $start) * 1000);

            if (substr($response, 0, 4) === 'SAMP') {
                $status = 'online';
                $online = ord($response[12]) + (ord($response[13]) << 8);
                $max    = ord($response[14]) + (ord($response[15]) << 8);
                $ping   = ($calc_ping > 0) ? $calc_ping : 1;
            }
        }
        fclose($socket);
    }

    // Đếm Thành viên & Factions từ MySQL
    $members  = 0;
    $factions = 0;
    $conn = @new mysqli($db_host, $db_user, $db_pass, $db_name);
    if (!$conn->connect_error) {
        // Sửa 'accounts' thành tên bảng lưu tài khoản trong DB của bạn nếu khác
        $q1 = $conn->query("SELECT COUNT(*) AS total FROM accounts");
        if ($q1) $members = (int)$q1->fetch_assoc()['total'];

        // Sửa 'factions' thành tên bảng lưu tổ chức/bang phái trong DB của bạn nếu khác
        $q2 = $conn->query("SELECT COUNT(*) AS total FROM factions");
        if ($q2) $factions = (int)$q2->fetch_assoc()['total'];
        $conn->close();
    }

    echo json_encode([
        'status'   => $status,
        'online'   => $online,
        'max'      => $max,
        'ping'     => $ping,
        'members'  => $members,
        'factions' => $factions
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>GTA SAN LIFE RP — Cộng đồng GTA San Andreas Roleplay</title>
  <style>
    :root {
      --bg: #08090d;
      --bg-elev: #11131a;
      --card: rgba(20, 23, 32, 0.85);
      --border: rgba(255, 255, 255, 0.08);
      --text: #f1f5f9;
      --muted: #94a3b8;
      --gold: #f59e0b;
      --gold-2: #fbbf24;
      --cyan: #06b6d4;
      --danger: #ef4444;
      --success: #10b981;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--text);
      line-height: 1.6;
      overflow-x: hidden;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    a { color: inherit; text-decoration: none; }
    button { font-family: inherit; cursor: pointer; }

    /* Background Effects */
    .ambient {
      position: fixed; inset: 0; z-index: -1; pointer-events: none;
      background:
        radial-gradient(circle at 12% 15%, rgba(245, 158, 11, 0.14), transparent 38%),
        radial-gradient(circle at 88% 20%, rgba(6, 182, 212, 0.13), transparent 40%),
        linear-gradient(180deg, #08090d 0%, #0d1017 100%);
    }
    .grid-lines {
      position: fixed; inset: 0; z-index: -1; pointer-events: none;
      background-image:
        linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
      background-size: 56px 56px;
      mask-image: linear-gradient(to bottom, rgba(0,0,0,0.8), transparent 90%);
    }

    /* Top Header */
    header {
      position: sticky; top: 0; z-index: 60;
      background: rgba(8, 9, 13, 0.86);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--border);
    }
    .nav-wrap {
      max-width: 1260px; margin: auto; padding: 12px 20px;
      display: flex; align-items: center; justify-content: space-between; gap: 16px;
    }
    .logo {
      display: flex; align-items: center; gap: 10px;
      font-weight: 900; letter-spacing: 1px; font-size: 1.15rem;
      white-space: nowrap;
    }
    .logo-box {
      width: 34px; height: 34px; border-radius: 8px;
      background: linear-gradient(135deg, var(--gold), #ea580c);
      display: grid; place-items: center; color: #090a0f;
      font-weight: 900; font-size: 0.95rem;
      box-shadow: 0 0 16px rgba(245, 158, 11, 0.4);
    }
    .logo span { color: var(--gold); }

    nav.menu {
      display: flex; align-items: center; gap: 4px; flex-wrap: wrap;
    }
    .nav-btn {
      background: transparent; border: none; color: var(--muted);
      padding: 8px 12px; border-radius: 8px; font-size: 0.86rem; font-weight: 700;
      text-transform: uppercase; letter-spacing: 0.4px;
      transition: all 0.2s ease;
    }
    .nav-btn:hover { color: #fff; background: rgba(255,255,255,0.06); }
    .nav-btn.active {
      color: var(--gold);
      background: rgba(245, 158, 11, 0.12);
      box-shadow: inset 0 -2px 0 var(--gold);
    }

    .nav-actions { display: flex; align-items: center; gap: 10px; }
    .btn {
      border: none; border-radius: 8px; padding: 9px 16px;
      font-weight: 700; font-size: 0.88rem; transition: all 0.18s ease;
      display: inline-flex; align-items: center; gap: 7px; white-space: nowrap;
    }
    .btn:active { transform: scale(0.97); }
    .btn-gold {
      background: linear-gradient(135deg, var(--gold), #f97316);
      color: #0b0d12;
      box-shadow: 0 6px 20px rgba(245, 158, 11, 0.28);
    }
    .btn-gold:hover { filter: brightness(1.08); transform: translateY(-1px); }
    .btn-outline {
      background: rgba(255,255,255,0.04); color: var(--text);
      border: 1px solid var(--border);
    }
    .btn-outline:hover { border-color: var(--cyan); color: var(--cyan); }
    .btn-cyan {
      background: rgba(6, 182, 212, 0.16); color: var(--cyan);
      border: 1px solid rgba(6, 182, 212, 0.4);
    }
    .btn-cyan:hover { background: var(--cyan); color: #061217; }

    /* Mobile menu toggle */
    .menu-toggle {
      display: none; background: transparent; border: 1px solid var(--border);
      color: var(--text); padding: 6px 10px; border-radius: 8px; font-size: 1.1rem;
    }

    /* Main Container & View Switching */
    main { flex: 1; max-width: 1260px; width: 100%; margin: auto; padding: 28px 20px 60px; }
    .view { display: none; animation: viewIn 0.35s cubic-bezier(0.22, 1, 0.36, 1); }
    .view.active { display: block; }
    @keyframes viewIn {
      from { opacity: 0; transform: translateY(14px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Home Hero */
    .hero-grid {
      display: grid; grid-template-columns: 1.25fr 0.75fr; gap: 24px;
      align-items: stretch; margin-bottom: 36px;
    }
    .hero-left {
      background: linear-gradient(135deg, rgba(20, 23, 32, 0.92), rgba(11, 13, 19, 0.92));
      border: 1px solid var(--border); border-radius: 16px; padding: 40px 34px;
      position: relative; overflow: hidden;
    }
    .hero-left::after {
      content: ""; position: absolute; top: 0; right: 0; width: 220px; height: 220px;
      background: radial-gradient(circle, rgba(245, 158, 11, 0.2), transparent 70%);
      pointer-events: none;
    }
    .status-pill {
      display: inline-flex; align-items: center; gap: 8px;
      background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35);
      color: var(--success); font-size: 0.78rem; font-weight: 800;
      padding: 5px 12px; border-radius: 6px; margin-bottom: 18px; letter-spacing: 0.5px;
    }
    .dot {
      width: 7px; height: 7px; border-radius: 50%; background: var(--success);
      box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); animation: pulse 1.8s infinite;
    }
    @keyframes pulse {
      0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
      70% { box-shadow: 0 0 0 9px rgba(16, 185, 129, 0); }
      100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    .hero-left h1 {
      font-size: clamp(2rem, 4vw, 3.1rem); font-weight: 900; line-height: 1.12;
      margin-bottom: 14px; letter-spacing: -0.5px;
    }
    .hero-left h1 span { color: var(--gold); }
    .hero-left p { color: var(--muted); font-size: 1rem; max-width: 560px; margin-bottom: 24px; }
    .hero-cta { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 22px; }

    .ip-bar {
      display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap;
      background: rgba(0,0,0,0.35); border: 1px solid var(--border);
      padding: 8px 12px; border-radius: 10px;
    }
    .ip-bar code { color: var(--gold-2); font-weight: 700; font-size: 0.92rem; }

    /* Hero Right Status Panel */
    .hero-right {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 16px; padding: 24px; display: flex; flex-direction: column; justify-content: space-between;
    }
    .stat-row {
      display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0;
    }
    .stat-box {
      background: rgba(255,255,255,0.03); border: 1px solid var(--border);
      border-radius: 10px; padding: 14px;
    }
    .stat-box .label { font-size: 0.78rem; color: var(--muted); text-transform: uppercase; }
    .stat-box .val { font-size: 1.45rem; font-weight: 900; color: #fff; margin-top: 2px; }
    .stat-box .val.gold { color: var(--gold); }
    .stat-box .val.cyan { color: var(--cyan); }

    /* Section Headings */
    .sec-head {
      display: flex; align-items: end; justify-content: space-between; gap: 12px;
      margin: 28px 0 18px; border-left: 4px solid var(--gold); padding-left: 14px;
    }
    .sec-head h2 { font-size: 1.45rem; font-weight: 800; }
    .sec-head p { color: var(--muted); font-size: 0.9rem; }

    /* Cards Grid */
    .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px; }
    .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; }
    .card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 14px; padding: 20px;
      transition: transform 0.2s ease, border-color 0.2s ease;
    }
    .card:hover { transform: translateY(-4px); border-color: rgba(245, 158, 11, 0.45); }
    .tag {
      display: inline-block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase;
      padding: 3px 9px; border-radius: 5px; margin-bottom: 10px;
      background: rgba(245, 158, 11, 0.14); color: var(--gold);
    }
    .tag.cyan { background: rgba(6, 182, 212, 0.14); color: var(--cyan); }
    .tag.red { background: rgba(239, 68, 68, 0.14); color: var(--danger); }
    .card h3 { font-size: 1.08rem; margin-bottom: 6px; }
    .card p { color: var(--muted); font-size: 0.9rem; }
    .meta { margin-top: 12px; font-size: 0.8rem; color: #64748b; display: flex; justify-content: space-between; }

    /* Table for Rankings & Forum */
    .table-wrap {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 14px; overflow-x: auto;
    }
    table { width: 100%; border-collapse: collapse; min-width: 580px; }
    th, td { padding: 14px 18px; text-align: left; border-bottom: 1px solid var(--border); font-size: 0.92rem; }
    th { color: var(--muted); font-size: 0.78rem; text-transform: uppercase; background: rgba(255,255,255,0.02); }
    tr:last-child td { border-bottom: none; }
    tr:hover td { background: rgba(255,255,255,0.02); }
    .rank-1 { color: var(--gold); font-weight: 900; }

    /* Shop Cards */
    .price { font-size: 1.25rem; font-weight: 900; color: var(--gold); margin: 12px 0; }

    /* Forms */
    .form-box {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 14px; padding: 24px; max-width: 660px;
    }
    .form-group { margin-bottom: 14px; }
    label { display: block; font-size: 0.85rem; color: var(--muted); margin-bottom: 6px; font-weight: 600; }
    input, select, textarea {
      width: 100%; padding: 11px 14px; border-radius: 8px;
      background: rgba(0,0,0,0.35); border: 1px solid var(--border);
      color: var(--text); font-family: inherit; font-size: 0.94rem;
    }
    input:focus, select:focus, textarea:focus { outline: none; border-color: var(--gold); }

    /* Modal */
    .modal-backdrop {
      position: fixed; inset: 0; background: rgba(0,0,0,0.72);
      backdrop-filter: blur(6px); z-index: 100;
      display: none; align-items: center; justify-content: center; padding: 16px;
    }
    .modal-backdrop.open { display: flex; }
    .modal {
      background: var(--bg-elev); border: 1px solid var(--border);
      border-radius: 16px; max-width: 440px; width: 100%; padding: 24px;
      animation: viewIn 0.25s ease;
    }
    .modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
    .close-btn { background: transparent; border: none; color: var(--muted); font-size: 1.3rem; }

    /* Toast */
    #toast {
      position: fixed; bottom: 20px; right: 20px; z-index: 120;
      background: #141824; border: 1px solid var(--gold); color: #fff;
      padding: 12px 18px; border-radius: 10px; font-size: 0.9rem; font-weight: 600;
      box-shadow: 0 10px 30px rgba(0,0,0,0.5);
      opacity: 0; transform: translateY(16px); pointer-events: none;
      transition: all 0.25s ease;
    }
    #toast.show { opacity: 1; transform: translateY(0); }

    footer {
      border-top: 1px solid var(--border); background: rgba(8, 9, 13, 0.9);
      padding: 24px 20px; text-align: center; color: var(--muted); font-size: 0.85rem;
    }

    @media (max-width: 960px) {
      .hero-grid { grid-template-columns: 1fr; }
      nav.menu { display: none; position: absolute; top: 100%; left: 0; right: 0; background: #0c0e14; padding: 12px; border-bottom: 1px solid var(--border); flex-direction: column; align-items: stretch; }
      nav.menu.open { display: flex; }
      .menu-toggle { display: block; }
    }
  </style>
</head>
<body>
  <div class="ambient"></div>
  <div class="grid-lines"></div>

  <!-- HEADER -->
  <header>
    <div class="nav-wrap">
      <div class="logo">
        <div class="logo-box">SL</div>
        <div>GTASAN LIFE | <span>ROLEPLAY</span></div>
      </div>

      <nav class="menu" id="main-menu">
        <button class="nav-btn active" onclick="switchView('home', this)">Trang chủ</button>
        <button class="nav-btn" onclick="switchView('news', this)">Tin tức</button>
        <button class="nav-btn" onclick="switchView('ranking', this)">Xếp hạng</button>
        <button class="nav-btn" onclick="switchView('forum', this)">Diễn đàn</button>
        <button class="nav-btn" onclick="switchView('shop', this)">Cửa hàng</button>
        <button class="nav-btn" onclick="switchView('topup', this)">Nạp Coin</button>
        <button class="nav-btn" onclick="switchView('support', this)">Hỗ trợ</button>
      </nav>

      <div class="nav-actions">
        <button class="btn btn-outline" onclick="openModal('auth-modal')">Tài khoản</button>
        <button class="btn btn-gold" onclick="openModal('download-modal')">Tải game</button>
        <button class="menu-toggle" onclick="document.getElementById('main-menu').classList.toggle('open')">☰</button>
      </div>
    </div>
  </header>

  <main>
    <!-- 1. TRANG CHỦ -->
    <section id="view-home" class="view active">
      <div class="hero-grid">
        <div class="hero-left">
          <div class="status-pill"><span class="dot" id="server-dot"></span> <span id="server-banner-status">SERVER ĐANG MỞ • PC & MOBILE</span></div>
          <h1>VIẾT NÊN CÂU CHUYỆN CỦA BẠN TẠI <span>GTA SAN LIFE ROLEPLAY</span></h1>
          <p>Máy chủ GTA San Andreas Roleplay thế hệ mới: kinh tế cân bằng, băng đảng tranh địa bàn, cảnh sát tuần tra 24/7 và cộng đồng thân thiện.</p>
          <div class="hero-cta">
            <button class="btn btn-gold" onclick="openModal('download-modal')">▶ Bắt đầu chơi ngay</button>
            <a class="btn btn-cyan" href="https://discord.gg/k4rmrnkwjf" target="_blank" rel="noreferrer">Discord Cộng đồng</a>
          </div>
          <div class="ip-bar">
            <span style="color:var(--muted);font-size:0.82rem;">IP SERVER:</span>
            <code id="server-ip">play.gtasanliferp.vn:7777</code>
            <button class="btn btn-outline" style="padding:5px 10px;font-size:0.78rem;" onclick="copyIP()">Copy</button>
          </div>
        </div>

        <div class="hero-right">
          <div>
            <div style="font-size:0.8rem;color:var(--gold);font-weight:800;letter-spacing:0.6px;">TRẠNG THÁI TRỰC TUYẾN</div>
            <div class="stat-row">
              <div class="stat-box">
                <div class="label">Online</div>
                <div class="val gold"><span id="stat-online">0</span> / <span id="stat-max">500</span></div>
              </div>
              <div class="stat-box">
                <div class="label">Ping TB</div>
                <div class="val cyan" id="stat-ping">-- ms</div>
              </div>
              <div class="stat-box">
                <div class="label">Thành viên</div>
                <div class="val" id="stat-members">0+</div>
              </div>
              <div class="stat-box">
                <div class="label">Factions</div>
                <div class="val" id="stat-factions">0</div>
              </div>
            </div>
          </div>
          <button class="btn btn-outline" style="width:100%;justify-content:center;" onclick="switchView('ranking', document.querySelectorAll('.nav-btn')[2])">Xem bảng xếp hạng →</button>
        </div>
      </div>

      <div class="sec-head">
        <div>
          <h2>BẢNG TIN MỚI NHẤT</h2>
          <p>Cập nhật sự kiện, bảo trì và patch notes mới từ BQT.</p>
        </div>
        <button class="btn btn-outline" onclick="switchView('news', document.querySelectorAll('.nav-btn')[1])">Tất cả tin →</button>
      </div>
      <div class="grid-3">
        <div class="card">
          <span class="tag">Cập nhật</span>
          <h3>Ra mắt hệ thống Độ xe & Gara ngầm v2.4</h3>
          <p>Thêm 18 mẫu xe mới, hệ thống neon gầm và nâng cấp động cơ theo cấp độ.</p>
          <div class="meta"><span>BQT San Life</span><span>21/12/2026</span></div>
        </div>
        <div class="card">
          <span class="tag cyan">Sự kiện</span>
          <h3>Giải đua đường phố cuối tuần — Tổng thưởng 50M</h3>
          <p>Đăng ký trực tiếp tại Discord trước 19h thứ Bảy để nhận vị trí xuất phát.</p>
          <div class="meta"><span>Event Team</span><span>19/12/2026</span></div>
        </div>
        <div class="card">
          <span class="tag red">Thông báo</span>
          <h3>Tuyển nhân sự LSPD & Bác sĩ MD đợt cuối năm</h3>
          <p>Mở đơn ứng tuyển trên mục Diễn đàn cho toàn bộ công dân cấp 3 trở lên.</p>
          <div class="meta"><span>Chính quyền</span><span>17/12/2026</span></div>
        </div>
      </div>
    </section>

    <!-- 2. TIN TỨC -->
    <section id="view-news" class="view">
      <div class="sec-head">
        <div>
          <h2>TIN TỨC & CẬP NHẬT</h2>
          <p>Theo dõi mọi thay đổi của máy chủ San Life RP.</p>
        </div>
      </div>
      <div class="grid-3">
        <div class="card">
          <span class="tag">Patch v2.4</span>
          <h3>Hệ thống độ xe & Gara ngầm</h3>
          <p>Tối ưu FPS khu vực trung tâm Los Santos, sửa lỗi đồng bộ cửa xe và thêm phụ kiện nội thất.</p>
          <div class="meta"><span>Admin</span><span>21/12/2026</span></div>
        </div>
        <div class="card">
          <span class="tag cyan">Sự kiện</span>
          <h3>X2 Kinh nghiệm nghề Trucker & Câu cá</h3>
          <p>Áp dụng từ thứ Sáu đến hết Chủ nhật tuần này cho toàn bộ người chơi.</p>
          <div class="meta"><span>Event Team</span><span>18/12/2026</span></div>
        </div>
        <div class="card">
          <span class="tag red">Bảo mật</span>
          <h3>Nâng cấp Anti-Cheat chặn aimbot/hack speed</h3>
          <p>Hệ thống tự động ghi log và cảnh báo về kênh quản trị trong thời gian thực.</p>
          <div class="meta"><span>Tech Team</span><span>15/12/2026</span></div>
        </div>
      </div>
    </section>

    <!-- 3. XẾP HẠNG -->
    <section id="view-ranking" class="view">
      <div class="sec-head">
        <div>
          <h2>BẢNG XẾP HẠNG SERVER</h2>
          <p>Top công dân giàu có và hoạt động năng nổ nhất tuần này.</p>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Hạng</th>
              <th>Tên nhân vật</th>
              <th>Tổ chức / Nghề</th>
              <th>Cấp độ</th>
              <th>Giờ chơi</th>
            </tr>
          </thead>
          <tbody>
            <tr><td class="rank-1">#1</td><td>Minh_Tri_LS</td><td>LSPD - Đại úy</td><td>42</td><td>318h</td></tr>
            <tr><td>#2</td><td>Hoang_Nam_Grove</td><td>Băng Grove</td><td>39</td><td>284h</td></tr>
            <tr><td>#3</td><td>Khang_Do_Xe</td><td>Chủ Gara</td><td>36</td><td>251h</td></tr>
            <tr><td>#4</td><td>Anh_Thu_MD</td><td>Bác sĩ MD</td><td>33</td><td>220h</td></tr>
            <tr><td>#5</td><td>Tuan_Trucker</td><td>Vận tải</td><td>30</td><td>195h</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 4. DIỄN ĐÀN -->
    <section id="view-forum" class="view">
      <div class="sec-head">
        <div>
          <h2>DIỄN ĐÀN CỘNG ĐỒNG</h2>
          <p>Thảo luận RP, đơn xin vào faction, báo lỗi và khiếu nại.</p>
        </div>
        <button class="btn btn-gold" onclick="showToast('Tính năng đăng bài cần nối backend / Discord!')">+ Đăng bài mới</button>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Chủ đề</th>
              <th>Danh mục</th>
              <th>Tác giả</th>
              <th>Trả lời</th>
            </tr>
          </thead>
          <tbody>
            <tr><td><strong>[Ghim] Nội quy Roleplay cơ bản & Mức xử phạt</strong></td><td><span class="tag red">Luật lệ</span></td><td>Admin</td><td>128</td></tr>
            <tr><td>Đơn ứng tuyển LSPD khóa 12 (Đang mở)</td><td><span class="tag cyan">Factions</span></td><td>LSPD_Chief</td><td>46</td></tr>
            <tr><td>Chia sẻ mẹo cày tiền nhanh cho người mới</td><td><span class="tag">Thảo luận</span></td><td>Khang_Do_Xe</td><td>32</td></tr>
            <tr><td>Báo lỗi kẹt xe tại khu vực bến cảng</td><td><span class="tag">Báo lỗi</span></td><td>Tuan_Trucker</td><td>7</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 5. CỬA HÀNG -->
    <section id="view-shop" class="view">
      <div class="sec-head">
        <div>
          <h2>CỬA HÀNG VẬT PHẨM</h2>
          <p>Dùng Coin để mua gói VIP, slot xe hoặc biển số đẹp (không pay-to-win).</p>
        </div>
      </div>
      <div class="grid-4">
        <div class="card">
          <span class="tag">VIP</span>
          <h3>Gói VIP Bạc (30 ngày)</h3>
          <p>+1 slot xe, lương nghề +15%, huy hiệu trên tên.</p>
          <div class="price">50 Coin</div>
          <button class="btn btn-gold" style="width:100%;justify-content:center;" onclick="showToast('Đã chọn Gói VIP Bạc (bản demo)')">Mua ngay</button>
        </div>
        <div class="card">
          <span class="tag">VIP</span>
          <h3>Gói VIP Vàng (30 ngày)</h3>
          <p>+2 slot xe, lương nghề +25%, ưu tiên vào server.</p>
          <div class="price">100 Coin</div>
          <button class="btn btn-gold" style="width:100%;justify-content:center;" onclick="showToast('Đã chọn Gói VIP Vàng (bản demo)')">Mua ngay</button>
        </div>
        <div class="card">
          <span class="tag cyan">Tiện ích</span>
          <h3>Thẻ đổi tên nhân vật</h3>
          <p>Đổi tên IC 1 lần theo chuẩn RP.</p>
          <div class="price">30 Coin</div>
          <button class="btn btn-cyan" style="width:100%;justify-content:center;" onclick="showToast('Đã chọn Thẻ đổi tên (bản demo)')">Mua ngay</button>
        </div>
        <div class="card">
          <span class="tag cyan">Tiện ích</span>
          <h3>Biển số xe tùy chỉnh</h3>
          <p>Tự chọn ký tự biển số độc quyền cho xe cá nhân.</p>
          <div class="price">40 Coin</div>
          <button class="btn btn-cyan" style="width:100%;justify-content:center;" onclick="showToast('Đã chọn Biển số tùy chỉnh (bản demo)')">Mua ngay</button>
        </div>
      </div>
    </section>

    <!-- 6. NẠP COIN -->
    <section id="view-topup" class="view">
      <div class="sec-head">
        <div>
          <h2>NẠP COIN TỰ ĐỘNG</h2>
          <p>Hỗ trợ chuyển khoản ngân hàng QR hoặc thẻ cào (bản giao diện demo).</p>
        </div>
      </div>
      <div class="form-box">
        <form onsubmit="event.preventDefault(); showToast('Đã tạo yêu cầu nạp (demo — nối cổng thanh toán để chạy thật)');">
          <div class="form-group">
            <label>Tên tài khoản / Nhân vật</label>
            <input type="text" required placeholder="VD: Nguyen_Van_A" />
          </div>
          <div class="form-group">
            <label>Mệnh giá nạp</label>
            <select>
              <option>20.000đ = 20 Coin</option>
              <option>50.000đ = 50 Coin</option>
              <option>100.000đ = 105 Coin (+5%)</option>
              <option>200.000đ = 220 Coin (+10%)</option>
            </select>
          </div>
          <button type="submit" class="btn btn-gold">Tạo mã QR thanh toán</button>
        </form>
      </div>
    </section>

    <!-- 7. HỖ TRỢ -->
    <section id="view-support" class="view">
      <div class="sec-head">
        <div>
          <h2>GỬI PHIẾU HỖ TRỢ</h2>
          <p>Báo lỗi game, khiếu nại xử phạt hoặc cần BQT trợ giúp.</p>
        </div>
      </div>
      <div class="form-box">
        <form onsubmit="event.preventDefault(); showToast('Đã gửi phiếu hỗ trợ thành công!');">
          <div class="form-group">
            <label>Tên nhân vật</label>
            <input type="text" required placeholder="VD: Nguyen_Van_A" />
          </div>
          <div class="form-group">
            <label>Discord ID / Tag</label>
            <input type="text" required placeholder="VD: user#1234" />
          </div>
          <div class="form-group">
            <label>Nội dung cần hỗ trợ</label>
            <textarea rows="4" required placeholder="Mô tả chi tiết vấn đề của bạn..."></textarea>
          </div>
          <button type="submit" class="btn btn-gold">Gửi yêu cầu</button>
        </form>
      </div>
    </section>
  </main>

  <footer>
    © 2026 <strong>SAN LIFE RP</strong> — Không liên kết chính thức với Rockstar Games.
  </footer>

  <!-- MODAL ĐĂNG NHẬP -->
  <div class="modal-backdrop" id="auth-modal" onclick="if(event.target===this) closeModal('auth-modal')">
    <div class="modal">
      <div class="modal-head">
        <h3>Đăng nhập tài khoản</h3>
        <button class="close-btn" onclick="closeModal('auth-modal')">✕</button>
      </div>
      <form onsubmit="event.preventDefault(); closeModal('auth-modal'); showToast('Đăng nhập thành công (bản demo)');">
        <div class="form-group">
          <label>Tên nhân vật / Email</label>
          <input type="text" required placeholder="Nguyen_Van_A" />
        </div>
        <div class="form-group">
          <label>Mật khẩu</label>
          <input type="password" required placeholder="••••••••" />
        </div>
        <button type="submit" class="btn btn-gold" style="width:100%;justify-content:center;">Đăng nhập</button>
      </form>
    </div>
  </div>

  <!-- MODAL TẢI GAME -->
  <div class="modal-backdrop" id="download-modal" onclick="if(event.target===this) closeModal('download-modal')">
    <div class="modal">
      <div class="modal-head">
        <h3>Tải game & Vào server</h3>
        <button class="close-btn" onclick="closeModal('download-modal')">✕</button>
      </div>
      <p style="color:var(--muted);font-size:0.9rem;margin-bottom:16px;">Chọn phiên bản phù hợp với thiết bị của bạn:</p>
      <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px;">
        <a href="#" class="btn btn-gold" style="justify-content:center;" onclick="event.preventDefault(); showToast('Đang tải Launcher PC...')">Tải bản PC (SA-MP / Open.MP)</a>
        <a href="#" class="btn btn-cyan" style="justify-content:center;" onclick="event.preventDefault(); showToast('Đang tải APK Mobile...')">Tải bản Mobile (Launcher)</a>
      </div>
      <div class="ip-bar" style="width:100%;justify-content:space-between;">
        <code>play.gtasanliferp.vn:7777</code>
        <button class="btn btn-outline" style="padding:5px 10px;font-size:0.78rem;" onclick="copyIP()">Copy IP</button>
      </div>
    </div>
  </div>

  <div id="toast"></div>

  <script>
    // 1. Chuyển tab trên trang web
    function switchView(viewId, btnEl) {
      document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
      document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
      const target = document.getElementById('view-' + viewId);
      if (target) target.classList.add('active');
      if (btnEl) btnEl.classList.add('active');
      document.getElementById('main-menu').classList.remove('open');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // 2. Mở / Đóng Modal
    function openModal(id) {
      document.getElementById(id).classList.add('open');
    }
    function closeModal(id) {
      document.getElementById(id).classList.remove('open');
    }

    // 3. Copy IP Server
    function copyIP() {
      const ipText = document.getElementById('server-ip').innerText;
      navigator.clipboard.writeText(ipText);
      showToast('Đã sao chép IP: ' + ipText);
    }

    // 4. Thông báo Toast góc phải
    let toastTimer;
    function showToast(msg) {
      const t = document.getElementById('toast');
      t.innerText = msg;
      t.classList.add('show');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => t.classList.remove('show'), 3000);
    }

    // 5. TỰ ĐỘNG ĐỒNG BỘ SỐ NGƯỜI CHƠI, PING, THÀNH VIÊN, FACTIONS
    async function syncServerStats() {
      try {
        const res = await fetch('?get_stats=1&t=' + Date.now());
        const data = await res.json();

        document.getElementById('stat-online').innerText   = data.online;
        document.getElementById('stat-max').innerText      = data.max;
        document.getElementById('stat-members').innerText  = Number(data.members).toLocaleString('en-US') + '+';
        document.getElementById('stat-factions').innerText = data.factions;

        const pingEl   = document.getElementById('stat-ping');
        const dotEl    = document.getElementById('server-dot');
        const bannerEl = document.getElementById('server-banner-status');

        if (data.status === 'online') {
          pingEl.innerText = data.ping + ' ms';
          pingEl.style.color = 'var(--cyan)';
          dotEl.style.background = 'var(--success)';
          bannerEl.innerText = 'SERVER ĐANG MỞ • PC & MOBILE';
        } else {
          pingEl.innerText = 'Offline';
          pingEl.style.color = 'var(--danger)';
          dotEl.style.background = 'var(--danger)';
          bannerEl.innerText = 'SERVER ĐANG BẢO TRÌ';
        }
      } catch (err) {
        console.error('Lỗi đồng bộ server:', err);
      }
    }

    syncServerStats();
    setInterval(syncServerStats, 5000); // Làm mới mỗi 5 giây
  </script>
</body>
</html>
