<?php
require_once '../config.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$app_id = $_GET['id'];

// Получение информации о приложении
$stmt = $pdo->prepare("SELECT a.*, c.name as category_name, s.name as subcategory_name 
                       FROM apps a 
                       JOIN categories c ON a.category_id = c.id 
                       LEFT JOIN subcategories s ON a.subcategory_id = s.id 
                       WHERE a.id = ?");
$stmt->execute([$app_id]);
$app = $stmt->fetch();

if (!$app) {
    header('Location: index.php');
    exit;
}

// Получение отзывов
$stmt = $pdo->prepare("SELECT * FROM reviews WHERE app_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$app_id]);
$reviews = $stmt->fetchAll();

$banned_authors = ['ustore', 'admin', 'uzbekistation', 'system', 'moderator', 'grill'];
$author = trim(mb_strtolower($app['author']));
$display_author = in_array($author, $banned_authors) ? 'uStore' : $app['author'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title><?php echo h($app['name']); ?> - uStore</title>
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
    .theme-dark h2 {
      color: #fff !important;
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
            <div class="title"><?php echo h($app['name']); ?></div>
            <div class="right">
              <a href="search.php" class="link">
                <i class="icon icon-search"></i>
              </a>
            </div>
          </div>
        </div>

        <!-- Контент -->
        <div class="page-content">
          <!-- Заголовок приложения -->
          <div class="block block-strong">
            <div class="row">
              <div class="col-auto">
                <img src="<?php echo (strpos($app['icon'], 'http') === 0 ? '' : '../') . h($app['icon']); ?>" alt="<?php echo h($app['name']); ?>" style="width: 120px; height: 120px; border-radius: 26px; object-fit: cover;">
              </div>
              <div class="col">
                <h2 style="margin: 0 0 8px 0; font-size: 28px; font-weight: 700;"><?php echo h($app['name']); ?></h2>
                <p style="margin: 0 0 8px 0; color: #666; font-size: 15px;">От <?php echo h($display_author); ?></p>
                <div style="margin-bottom: 16px;">
                  <span class="badge color-blue"><?php echo h($app['category_name']); ?></span>
                  <?php if (!empty($app['subcategory_name'])): ?>
                  <span class="badge color-gray"><?php echo h($app['subcategory_name']); ?></span>
                  <?php endif; ?>
                </div>
                <div style="color: #666; font-size: 14px; margin-bottom: 16px; line-height: 1.6;">
                  <div><strong>Версия:</strong> <?php echo h($app['version']); ?></div>
                  <div><strong>iOS:</strong> <?php echo h($app['ios_version']); ?></div>
                  <?php if (!empty($app['arch_type'])): ?>
                  <div><strong>Архитектура:</strong> <?php echo h($app['arch_type']); ?></div>
                  <?php endif; ?>
                </div>
                <div>
                  <?php if (!empty($app['arm32_url']) || !empty($app['arm64_url'])): ?>
                    <?php if (!empty($app['arm32_url'])): ?>
                      <a href="<?php echo h($app['arm32_url']); ?>" class="button button-fill external">ARM32</a><br>
                    <?php endif; ?>
                    <?php if (!empty($app['arm64_url'])): ?>
                      <a href="<?php echo h($app['arm64_url']); ?>" class="button button-fill external">ARM64</a>
                    <?php endif; ?>
                  <?php else: ?>
                    <a href="../download.php?id=<?php echo $app_id; ?>" class="button button-fill external">Скачать</a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- Описание -->
          <?php if (!empty($app['description'])): ?>
          <div class="block">
            <div class="block-title">Описание</div>
            <div class="block block-strong">
              <p style="line-height: 1.6; color: #333; font-size: 15px;"><?php echo nl2br(h($app['description'])); ?></p>
              <?php if (!empty($app['host'])): ?>
              <p style="margin-top: 16px; color: #666; font-size: 14px;">
                <strong>Хостинг:</strong> <?php echo h($app['host']); ?>
              </p>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>

          <!-- Отзывы -->
          <?php if (!empty($reviews)): ?>
          <div class="block">
            <div class="block-title">Отзывы (<?php echo count($reviews); ?>)</div>
            <div class="list media-list">
              <ul>
                <?php foreach ($reviews as $review): ?>
                <li>
                  <div class="item-content">
                    <div class="item-inner">
                      <div class="item-title-row">
                        <div class="item-title"><?php echo $review['is_anonymous'] ? 'Аноним' : h($review['username']); ?></div>
                        <div class="item-after">
                          <?php echo str_repeat('★', $review['stars']) . str_repeat('☆', 5 - $review['stars']); ?>
                        </div>
                      </div>
                      <div class="item-subtitle" style="color: #999; font-size: 12px;">
                        <?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?>
                      </div>
                      <div class="item-text" style="margin-top: 8px; color: #333;">
                        <?php echo nl2br(h($review['message'])); ?>
                      </div>
                    </div>
                  </div>
                </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
          <?php endif; ?>

          <!-- Ссылка на полную версию -->
          <div class="block block-strong">
            <p class="text-align-center text-color-gray text-sm">
              Для написания отзыва откройте <a href="../app.php?id=<?php echo $app_id; ?>" class="external">полную версию страницы</a>
            </p>
          </div>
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

