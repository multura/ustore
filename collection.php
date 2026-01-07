<?php
require_once '../config.php';

$collection_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$collection_id) {
    header('Location: index.php');
    exit;
}

// Получение информации о коллекции
$stmt = $pdo->prepare("SELECT * FROM collections WHERE id = ?");
$stmt->execute([$collection_id]);
$collection = $stmt->fetch();

if (!$collection) {
    header('Location: index.php');
    exit;
}

// Получение приложений в коллекции
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category_name 
    FROM collection_apps ca 
    JOIN apps a ON ca.app_id = a.id 
    JOIN categories c ON a.category_id = c.id 
    WHERE ca.collection_id = ? 
    ORDER BY ca.order_num ASC, a.created_at DESC
");
$stmt->execute([$collection_id]);
$apps = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title><?php echo h($collection['name']); ?> - uStore</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, user-scalable=no, viewport-fit=cover">
  <meta name="theme-color" content="#007aff">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

  <!-- Framework7 из локальных файлов -->
  <link rel="stylesheet" href="css/framework7.bundle.min.css">
  <link rel="stylesheet" href="css/icons.css">
  <link rel="stylesheet" href="css/fonts.css">
  <style>
    /* Исправление кликабельности */
    .button {
      cursor: pointer;
      pointer-events: auto;
    }
    .item-link {
      cursor: pointer;
      pointer-events: auto;
    }
    /* Исправление для темной темы - App Store стиль */
    .theme-dark {
      background-color: #000 !important;
    }
    .theme-dark .text-color-black,
    .theme-dark .text-color-black *,
    .theme-dark [class*="text-color-black"] {
      color: #fff !important;
    }
    .theme-dark .text-color-gray,
    .theme-dark .text-color-gray *,
    .theme-dark [class*="text-color-gray"] {
      color: rgba(255, 255, 255, 0.7) !important;
    }
    .theme-dark .item-title,
    .theme-dark .item-title * {
      color: #fff !important;
    }
    .theme-dark .item-subtitle,
    .theme-dark .item-subtitle * {
      color: rgba(255, 255, 255, 0.7) !important;
    }
    .theme-dark .block-title,
    .theme-dark .block-title * {
      color: #fff !important;
    }
    .theme-dark p,
    .theme-dark p *,
    .theme-dark div,
    .theme-dark span {
      color: rgba(255, 255, 255, 0.9) !important;
    }
    .theme-dark h1,
    .theme-dark h2,
    .theme-dark h3,
    .theme-dark h4,
    .theme-dark h5,
    .theme-dark h6 {
      color: #fff !important;
    }
    .theme-dark .page-content {
      background-color: #000 !important;
    }
    .theme-dark .block {
      background-color: transparent !important;
    }
    .theme-dark .card {
      background-color: rgba(255, 255, 255, 0.05) !important;
    }
    /* Переопределение inline стилей для темной темы */
    .theme-dark [style*="color"] {
      color: rgba(255, 255, 255, 0.9) !important;
    }
    .theme-dark [style*="color: #333"],
    .theme-dark [style*="color:#333"] {
      color: rgba(255, 255, 255, 0.9) !important;
    }
    .theme-dark [style*="color: #666"],
    .theme-dark [style*="color:#666"] {
      color: rgba(255, 255, 255, 0.7) !important;
    }
    /* App Store стиль */
    .block-title {
      font-size: 28px !important;
      font-weight: 700 !important;
      margin-bottom: 16px !important;
      padding-left: 16px;
      padding-right: 16px;
    }
    .block {
      margin: 0;
      padding: 16px 0;
    }
    .block-strong {
      padding: 16px;
      margin: 0;
      border-radius: 16px;
    }
    .page-content {
      padding-bottom: 20px;
      padding-top: 56px !important; /* Отступ для навбара */
      overflow-x: hidden !important;
    }
    /* Исправление для safe-areas */
    .safe-areas .page-content {
      padding-top: calc(56px + env(safe-area-inset-top)) !important;
      padding-bottom: calc(20px + env(safe-area-inset-bottom)) !important;
    }
    /* Исправление обрезки заголовков */
    .block-title {
      padding-top: 0 !important;
      margin-top: 0 !important;
      overflow: visible !important;
      text-overflow: clip !important;
      white-space: normal !important;
      line-height: 1.2 !important;
      display: block !important;
    }
    /* Дополнительные исправления для предотвращения обрезки */
    .view {
      overflow: visible;
    }
    .page {
      overflow: visible;
    }
    .block-title,
    h1, h2, h3, h4, h5, h6 {
      overflow: visible !important;
      text-overflow: clip !important;
      white-space: normal !important;
      word-wrap: break-word !important;
    }
    /* Навбар не должен перекрывать контент */
    .block:first-child {
      padding-top: 16px !important;
      margin-top: 0 !important;
    }
    .block:first-child .block-title {
      padding-top: 0 !important;
      margin-top: 0 !important;
    }
    /* Предотвращение горизонтальной прокрутки */
    .row, .col-50, .col-33, .col-25, .col-auto, .col {
      overflow-x: hidden !important;
      max-width: 100% !important;
      box-sizing: border-box;
    }
    .list, .block, .block-strong {
      overflow-x: hidden !important;
      max-width: 100% !important;
    }
    .list ul {
      overflow-x: hidden !important;
      max-width: 100% !important;
    }
    /* Исправление ширины блоков */
    .block {
      width: 100% !important;
      box-sizing: border-box;
    }
    .block-strong {
      width: 100% !important;
      box-sizing: border-box;
    }
    .block-title {
      width: 100% !important;
      box-sizing: border-box;
    }
    .list {
      width: 100% !important;
      box-sizing: border-box;
    }
    .page-content {
      width: 100% !important;
      box-sizing: border-box;
    }
    /* Стили для коллекции */
    .collection-cover {
      width: 100%;
      max-width: 100%;
      height: 200px;
      border-radius: 16px;
      margin-bottom: 16px;
      object-fit: cover;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 64px;
    }
    .collection-cover img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 16px;
    }
    .list .item-content {
      padding-left: 16px;
      padding-right: 16px;
      min-height: 70px;
    }
    .item-media img {
      width: 60px !important;
      height: 60px !important;
      border-radius: 14px !important;
    }
    .item-title {
      font-size: 17px !important;
      font-weight: 600 !important;
      margin-bottom: 4px;
    }
    .item-subtitle {
      font-size: 14px !important;
      line-height: 1.4;
    }
  </style>
</head>
<body>
  <div id="app">
    <div class="statusbar"></div>

    <div class="view view-main safe-areas">
      <div class="page">
        <!-- Верхний бар -->
        <div class="navbar">
          <div class="navbar-bg"></div>
          <div class="navbar-inner">
            <div class="left">
              <a href="index.php" class="link external">
                <i class="icon icon-back"></i>
                <span class="if-not-md">Назад</span>
              </a>
            </div>
            <div class="title"><?php echo h($collection['name']); ?></div>
            <div class="right"></div>
          </div>
        </div>

        <!-- Контент -->
        <div class="page-content">
          <!-- Заголовок коллекции -->
          <div class="block block-strong">
            <div class="collection-cover">
              <?php if (!empty($collection['cover_image'])): ?>
                <img src="<?php echo (strpos($collection['cover_image'], 'http') === 0 ? '' : '../') . h($collection['cover_image']); ?>" alt="<?php echo h($collection['name']); ?>">
              <?php else: ?>
                <div style="color: white;">📱</div>
              <?php endif; ?>
            </div>
            <?php if (!empty($collection['description'])): ?>
              <p style="line-height: 1.6; color: #333; font-size: 15px; margin-top: 16px;"><?php echo nl2br(h($collection['description'])); ?></p>
            <?php endif; ?>
          </div>

          <!-- Список приложений -->
          <?php if (!empty($apps)): ?>
          <div class="block">
            <div class="block-title">Приложения</div>
            <div class="list media-list">
              <ul>
                <?php foreach ($apps as $app): ?>
                <li>
                  <a href="app.php?id=<?php echo $app['id']; ?>" class="item-link item-content external">
                    <div class="item-media">
                      <img src="<?php echo (strpos($app['icon'], 'http') === 0 ? '' : '../') . h($app['icon']); ?>" alt="<?php echo h($app['name']); ?>">
                    </div>
                    <div class="item-inner">
                      <div class="item-title-row">
                        <div class="item-title"><?php echo h($app['name']); ?></div>
                      </div>
                      <div class="item-subtitle">
                        <?php echo h($app['category_name']); ?> · v<?php echo h($app['version']); ?> · <?php echo h($app['author']); ?>
                        <?php if (!empty($app['arch_type'])): ?>
                          · <?php echo h($app['arch_type']); ?>
                        <?php endif; ?>
                      </div>
                    </div>
                  </a>
                </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
          <?php else: ?>
          <div class="block block-strong">
            <p class="text-align-center text-color-gray">В этой коллекции пока нет приложений.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Framework7 из локальных файлов -->
  <script src="js/framework7.bundle.min.js"></script>
  <script>
    var app = new Framework7({
      root: '#app',
      name: 'uStore',
      theme: 'ios',
      routes: [],
    });

    // Поддержка темной темы
    function initDarkTheme() {
      var isDark = false;
      if (localStorage.getItem('darkTheme') === 'true') {
        isDark = true;
      } else if (localStorage.getItem('darkTheme') === null) {
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
          isDark = true;
        }
      }
      if (isDark) {
        app.root.addClass('theme-dark');
      } else {
        app.root.removeClass('theme-dark');
      }
    }
    initDarkTheme();
  </script>
</body>
</html>

