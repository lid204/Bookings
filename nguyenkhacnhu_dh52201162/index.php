<?php
// 1. KẾT NỐI (Tại thư mục gốc)
require 'config.php'; 

// Xử lý thông báo (Toast)
$alert_html = '';
if (isset($_GET['booking_status']) && $_GET['booking_status'] === 'success') {
    $alert_html = '
    <div id="success-toast" class="toast-notification">
        <div class="toast-icon">✅</div>
        <div class="toast-content">
            <div class="toast-title">Thành công!</div>
            <div class="toast-message">Yêu cầu của bạn đã được gửi.</div>
        </div>
    </div>
    <script>setTimeout(() => document.getElementById("success-toast").classList.add("hide"), 5000);</script>';
}

try {
    // Lấy danh mục
    $stmt_cat = $pdo->prepare("SELECT * FROM categories ORDER BY id");
    $stmt_cat->execute();
    $db_categories = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);

    // Lấy dịch vụ
    $stmt_serv = $pdo->prepare("SELECT s.*, c.code as cat_code FROM services s JOIN categories c ON s.category_id = c.id WHERE s.is_active = 1 ORDER BY s.category_id, s.id");
    $stmt_serv->execute();
    $all_services = $stmt_serv->fetchAll(PDO::FETCH_ASSOC);
    
    // JSON cho JS
    $services_for_js = [];
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    $is_logged_in = isset($_SESSION['user_id']);
    
    foreach ($all_services as $s) {
        $cat = $s['cat_code'];
        // Ảnh placeholder nếu thiếu
        $img_path = (!empty($s['image']) && file_exists("img/" . $s['image'])) ? "img/" . $s['image'] : "https://placehold.co/600x400?text=" . urlencode($s['name']);
        
        $services_for_js[$cat][] = [
            'id' => $s['id'],
            'title' => $s['name'],
            'desc' => $s['description'],
            'price' => number_format($s['price'], 0, ',', '.'),
            'time' => $s['min_hours'] . 'h - ' . $s['max_hours'] . 'h',
            'img' => $img_path,
            'link' => $is_logged_in ? "book.php?service_id=" . $s['id'] : "login.php"
        ];
    }
    
    // Màu nền mặc định
    $gradients = [
        'linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%)', 
        'linear-gradient(135deg, #059669 0%, #047857 100%)', 
        'linear-gradient(135deg, #D97706 0%, #B45309 100%)', 
        'linear-gradient(135deg, #7C3AED 0%, #6D28D9 100%)'
    ];
} catch (PDOException $e) { die("Lỗi: " . $e->getMessage()); }

include 'includes/header.php'; 
?>

    <?= $alert_html ?>

    <div class="hero-section">
        <h2 class="hero-title">Tìm không gian hoàn hảo <br> cho trải nghiệm của bạn</h2>
        <p class="hero-desc">Khám phá các dịch vụ phòng học, studio, thể thao và tổ chức tiệc với chất lượng tốt nhất.</p>
    </div>

    <div class="category-grid" id="categoryGrid">
      <?php $i=0; foreach($db_categories as $cat): ?>
        <?php 
            $bg = $gradients[$i % count($gradients)]; 
            $i++;
            $bg_style = !empty($cat['image']) && file_exists("img/".$cat['image']) ? "background-image: url('img/{$cat['image']}');" : "background: {$bg};";
        ?>
          <div class="category-card" data-id="<?= $cat['code'] ?>" onclick="showServices('<?= $cat['code'] ?>')">
            <div class="card-bg" style="<?= $bg_style ?>"></div>
            <div class="card-overlay"></div>
            <div class="card-content">
                <div class="cat-id">Danh mục 0<?= $cat['id'] ?></div>
                <div class="cat-name"><?= $cat['name'] ?></div>
                <div class="cat-action">Xem chi tiết &rarr;</div>
            </div>
          </div>
      <?php endforeach; ?>
    </div>

    <div id="servicesDisplay" class="service-panel"></div>

    <script>
        const SERVICES = <?php echo json_encode($services_for_js); ?>;
        const displayArea = document.getElementById('servicesDisplay');

        function showServices(catCode) {
            const list = SERVICES[catCode] || [];
            let categoryName = "Dịch vụ";
            try { categoryName = document.querySelector(`.category-card[data-id="${catCode}"] .cat-name`).innerText; } catch(e) {}

            displayArea.innerHTML = '';
            displayArea.style.display = 'block';

            let html = `<div class="panel-header">${categoryName}</div>`;

            if(list.length === 0){
                html += '<div class="empty-service-msg">Chưa có dịch vụ nào trong danh mục này.</div>';
            } else {
                list.forEach(s => {
                    let actionBtn = s.link.includes('login.php') 
                        ? `<a href="${s.link}" class="btn-login-req">🔒 Đăng nhập để đặt</a>`
                        : `<a href="${s.link}" class="btn-book">Đặt Ngay &rarr;</a>`;

                    html += `
                    <div class="service-card">
                        <div class="svc-img"><img src="${s.img}" alt="${s.title}"></div>
                        <div class="svc-info">
                            <div class="svc-name">${s.title}</div>
                            <div class="svc-desc">${s.desc}</div>
                            <div class="svc-meta">
                                <div class="svc-price">${s.price}đ</div>
                                <div class="svc-time">⏱ ${s.time}</div>
                            </div>
                            ${actionBtn}
                        </div>
                    </div>`;
                });
            }
            displayArea.innerHTML = html;
            
            setTimeout(() => { 
                const yOffset = -80;
                const y = displayArea.getBoundingClientRect().top + window.pageYOffset + yOffset;
                window.scrollTo({top: y, behavior: 'smooth'});
            }, 100);
        }
    </script>

<?php include 'includes/footer.php'; ?>