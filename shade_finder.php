<?php
$page_title = 'Personal Color Test';
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/personal_color.php';

$profiles = getPersonalColorProfiles();
$products = getInStockProducts($conn);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>Personal Color Test</h1>
        <p>ทำแบบทดสอบเพื่อค้นหา Personal Color ที่เหมาะกับคุณ และรับคำแนะนำสินค้าจากสต็อก Kage Beauty</p>
    </div>
</div>

<section class="section">
    <div class="container">
        <div class="shade-finder" id="personalColorQuiz"
             data-profiles='<?= htmlspecialchars(json_encode($profiles, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>'
             data-products='<?= htmlspecialchars(json_encode($products, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>'>

            <div class="quiz-progress" id="quizProgress">
                <span class="progress-dot active"></span>
                <span class="progress-dot"></span>
                <span class="progress-dot"></span>
                <span class="progress-dot"></span>
                <span class="progress-dot"></span>
            </div>

            <div class="quiz-step active" data-step="1" data-key="vein">
                <span class="quiz-step-label">ข้อ 1/5</span>
                <h2>สีเส้นเลือดที่ข้อมือของคุณใกล้เคียงสีไหน?</h2>
                <p class="quiz-step-desc">มองเส้นเลือดบริเวณข้อมือใต้แสงธรรมชาติ</p>
                <div class="quiz-options">
                    <button class="quiz-option" data-value="cool">
                        <span class="quiz-option-icon">💙</span>
                        น้ำเงิน / ม่วง
                        <small>Undertone เย็น</small>
                    </button>
                    <button class="quiz-option" data-value="warm">
                        <span class="quiz-option-icon">💚</span>
                        เขียว / olive
                        <small>Undertone อุ่น</small>
                    </button>
                </div>
            </div>

            <div class="quiz-step" data-step="2" data-key="fabric">
                <span class="quiz-step-label">ข้อ 2/5</span>
                <h2>สีผ้าใดทำให้ใบหน้าดูสดใสกว่า?</h2>
                <p class="quiz-step-desc">ลองนึกถึงเวลาใส่เสื้อสีขาวเทียบกับครีม/ไอvory</p>
                <div class="quiz-options">
                    <button class="quiz-option" data-value="cool">
                        <span class="quiz-option-icon">⬜</span>
                        ขาวสนิท / เงิน
                        <small>ดูสดใส ผิวกระจ่าง</small>
                    </button>
                    <button class="quiz-option" data-value="warm">
                        <span class="quiz-option-icon">🟡</span>
                        ครีม / ไอvory / ทอง
                        <small>ดูสว่าง ผิวอุ่น</small>
                    </button>
                </div>
            </div>

            <div class="quiz-step" data-step="3" data-key="jewelry">
                <span class="quiz-step-label">ข้อ 3/5</span>
                <h2>เครื่องประดับแบบไหนเหมาะกับคุณมากกว่า?</h2>
                <div class="quiz-options">
                    <button class="quiz-option" data-value="cool">
                        <span class="quiz-option-icon">🪙</span>
                        เงิน / โรสโกลด์
                        <small>เข้ากับโทนผิวเย็น</small>
                    </button>
                    <button class="quiz-option" data-value="warm">
                        <span class="quiz-option-icon">✨</span>
                        ทอง / Rose Gold
                        <small>เข้ากับโทนผิวอุ่น</small>
                    </button>
                </div>
            </div>

            <div class="quiz-step" data-step="4" data-key="sun">
                <span class="quiz-step-label">ข้อ 4/5</span>
                <h2>เมื่อออกแดด ผิวของคุณมักจะ...</h2>
                <div class="quiz-options">
                    <button class="quiz-option" data-value="light">
                        <span class="quiz-option-icon">☀️</span>
                        ไหม้แดดง่าย
                        <small>ผิวสว่าง แดดไม่ค่อยแทน</small>
                    </button>
                    <button class="quiz-option" data-value="deep">
                        <span class="quiz-option-icon">🌞</span>
                        แทนง่าย
                        <small>ผิวเข้มขึ้นเมื่อโดนแดด</small>
                    </button>
                </div>
            </div>

            <div class="quiz-step" data-step="5" data-key="contrast">
                <span class="quiz-step-label">ข้อ 5/5</span>
                <h2>ลักษณะสีผม คิ้ว และตาของคุณ</h2>
                <div class="quiz-options">
                    <button class="quiz-option" data-value="soft">
                        <span class="quiz-option-icon">🌸</span>
                        โทนอ่อน นุ่ม  contrast ต่ำ
                        <small>Spring / Summer</small>
                    </button>
                    <button class="quiz-option" data-value="strong">
                        <span class="quiz-option-icon">🖤</span>
                        โทนเข้ม contrast ชัด
                        <small>Autumn / Winter</small>
                    </button>
                </div>
            </div>

            <div class="quiz-step" id="quizResult">
                <div class="pc-result">
                    <p class="pc-result-badge" id="pcBadge">Personal Color</p>
                    <h2 id="pcName"></h2>
                    <p class="pc-result-desc" id="pcDesc"></p>

                    <div class="pc-palette" id="pcPalette"></div>

                    <div class="pc-tips">
                        <h3>โทนสี & ผลิตภัณฑ์ที่เหมาะ</h3>
                        <ul id="pcTips"></ul>
                    </div>

                    <div class="pc-products">
                        <h3>สินค้าแนะนำจากสต็อก</h3>
                        <p class="pc-products-note" id="pcStockNote"></p>
                        <div class="product-grid" id="pcProductGrid"></div>
                        <p class="pc-empty" id="pcEmpty" hidden>ขณะนี้ยังไม่มีสินค้าในสต็อกที่ตรงกับ Personal Color ของคุณ</p>
                    </div>

                    <div class="pc-result-actions">
                        <a href="products.php" class="btn btn-primary">ดูสินค้าทั้งหมด</a>
                        <button type="button" class="btn btn-outline" id="restartQuiz">ทำแบบทดสอบใหม่</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="/kage_ecommerce/assets/js/shade_finder.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
