<?php
require_once '../config.php';

// Карусель
$stmt = $pdo->query("SELECT * FROM carousel ORDER BY order_num");
$carousel = $stmt->fetchAll();

// Категории (основные)
$stmt = $pdo->prepare("SELECT * FROM categories WHERE name IN ('Приложения', 'Игры', 'Твики') ORDER BY FIELD(name, 'Приложения', 'Игры', 'Твики')");
$stmt->execute();
$main_categories = $stmt->fetchAll();

// Избранные приложения
$stmt = $pdo->query("
    SELECT a.*, c.name as category_name 
    FROM favorites f 
    JOIN apps a ON f.app_id = a.id 
    JOIN categories c ON a.category_id = c.id 
    ORDER BY f.created_at DESC
    LIMIT 12
");
$favorites = $stmt->fetchAll();

// Коллекции
$collections = [];
try {
    $stmt = $pdo->query("SELECT * FROM collections ORDER BY created_at DESC LIMIT 6");
    $collections = $stmt->fetchAll();
    
    // Добавляем количество приложений в каждой коллекции
    foreach ($collections as &$collection) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM collection_apps WHERE collection_id = ?");
        $stmt->execute([$collection['id']]);
        $result = $stmt->fetch();
        $collection['apps_count'] = $result['count'] ?? 0;
    }
    unset($collection);
} catch (Exception $e) {}

// Логика поиска
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : null;

// Получение категорий для фильтра
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Поиск приложений
$search_apps = [];
if (!empty($search_query)) {
    $query = "SELECT a.*, c.name as category_name 
              FROM apps a 
              JOIN categories c ON a.category_id = c.id 
              WHERE (a.name LIKE ? OR a.description LIKE ? OR a.author LIKE ?)";
    $params = ["%$search_query%", "%$search_query%", "%$search_query%"];
    
    if ($category_filter) {
        $query .= " AND a.category_id = ?";
        $params[] = $category_filter;
    }
    
    $query .= " ORDER BY a.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $search_apps = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>uStore k</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, user-scalable=no, viewport-fit=cover">
  <meta name="theme-color" content="#007aff">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

  <!-- Framework7 из локальных файлов -->
  <link rel="stylesheet" href="css/framework7.bundle.min.css">
  <link rel="stylesheet" href="css/icons.css">
  <link rel="stylesheet" href="css/fonts.css">
  
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=search" />
  
  <style>
    /* Исправление кликабельности карточек и ссылок */
    .card, .card a {
      cursor: pointer;
      pointer-events: auto;
      position: relative;
      z-index: 1;
    }
    .item-link {
      cursor: pointer;
      pointer-events: auto;
    }
    .tab-link {
      cursor: pointer;
      pointer-events: auto;
    }
    /* Гарантируем работу внешних ссылок */
    a.external, a[href*="search.php"], a[href*="app.php"] {
      pointer-events: auto !important;
      cursor: pointer !important;
    }
    /* Убираем линии (border) у карточек */
    .card {
      border: none !important;
      outline: none !important;
      box-shadow: none !important;
    }
    .card-outline {
      border: none !important;
      outline: none !important;
    }
    .card.card-outline {
      border: none !important;
      box-shadow: none !important;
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
    /* App Store стиль - большие карточки и современные отступы */
    .card {
      border-radius: 16px !important;
      margin-bottom: 16px;
      padding: 0 !important;
      transition: transform 0.2s, opacity 0.2s;
    }
    .card:active {
      transform: scale(0.98);
      opacity: 0.8;
    }
    .card-content {
      padding: 20px !important;
    }
    .card-content-padding {
      padding: 20px !important;
    }
    .block-title {
      font-size: 28px !important;
      font-weight: 700 !important;
      margin-bottom: 16px !important;
      padding-left: 16px;
      padding-right: 16px;
    }
    .row {
      padding: 0 8px;
      margin: 0;
      overflow-x: hidden !important;
      max-width: 100% !important;
      box-sizing: border-box;
    }
    /* Предотвращение горизонтальной прокрутки */
    .tabs, .tab, .page-content, .view, .page {
      overflow-x: hidden !important;
      max-width: 100% !important;
    }
    .block-strong {
      overflow-x: hidden !important;
      max-width: 100% !important;
    }
    .col-50, .col-33, .col-25, .col-auto, .col {
      overflow-x: hidden !important;
      max-width: 100% !important;
      box-sizing: border-box;
    }
    .list {
      overflow-x: hidden !important;
      max-width: 100% !important;
    }
    .list ul {
      overflow-x: hidden !important;
      max-width: 100% !important;
    }
    .col-50 {
      padding: 8px;
    }
    .col-33 {
      padding: 8px;
    }
    .col-25 {
      padding: 8px;
    }
    .list {
      margin: 0;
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
    .page-content {
      padding-bottom: 80px !important; /* Увеличенный отступ для таббара */
      padding-top: 56px !important; /* Отступ для навбара */
      overflow-x: hidden;
    }
    /* Исправление для safe-areas */
    .safe-areas .page-content {
      padding-top: calc(56px + env(safe-area-inset-top)) !important;
      padding-bottom: calc(80px + env(safe-area-inset-bottom)) !important;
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
    .tab {
      padding-bottom: 0;
      overflow-y: auto;
      -webkit-overflow-scrolling: touch;
    }
    .tabs {
      padding-bottom: 0;
    }
    /* Первый блок в табе не должен обрезаться */
    .tab > .block:first-child {
      padding-top: 16px !important;
      margin-top: 0 !important;
    }
    .tab > .block:first-child .block-title {
      padding-top: 0 !important;
      margin-top: 0 !important;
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
    .block {
      margin: 0;
      padding: 16px 0;
    }
    .block-strong {
      padding: 16px;
      margin: 0;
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
    .row {
      width: 100% !important;
      box-sizing: border-box;
    }
    .list {
      width: 100% !important;
      box-sizing: border-box;
    }
    .card {
      width: 100% !important;
      box-sizing: border-box;
    }
    .page-content {
      width: 100% !important;
      box-sizing: border-box;
    }
    .tabs {
      width: 100% !important;
      box-sizing: border-box;
    }
    .tab {
      width: 100% !important;
      box-sizing: border-box;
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
            <div class="left"></div>
            <div class="title">uStore</div>
            <div class="right"></div>
          </div>
        </div>

        <!-- Нижняя навигация -->
        <div class="toolbar toolbar-bottom tabbar-labels">
        <div class="toolbar-inner">
          <a href="#tab-home" class="tab-link tab-link-active">
            <i class="icon f7-icons if-not-md">house_fill</i>
            <i class="icon material-icons if-md">house_fill</i>
            <span class="tabbar-label">Главная</span>
          </a>

          <a href="#tab-collections" class="tab-link">
            <i class="icon f7-icons if-not-md">square_fill_on_square_fill</i>
            <i class="icon material-icons if-md">square_fill_on_square_fill</i>
            <span class="tabbar-label">Коллекции</span>
          </a>

          <a href="#tab-search" class="tab-link">
            <i class="icon f7-icons if-not-md">search</i>
            <i class="icon material-icons if-md">search</i>
            <span class="tabbar-label">Поиск</span>
          </a>
        </div>
        </div>
      
        <!-- Контент -->
        <div class="page-content">
          <div class="tabs">
            <!-- Главная -->
            <div id="tab-home" class="tab tab-active" data-name="home">
            <!-- Избранные приложения -->
            <?php if (!empty($favorites)): ?>
            <div class="block">
              <div class="block-title">Избранное</div>
              <div class="block-strong">
                <div class="row">
                  <?php foreach ($favorites as $app): ?>
                  <div class="col-50 medium-33 large-25">
                    <a href="app.php?id=<?php echo $app['id']; ?>" class="card external">
                      <div class="card-content card-content-padding">
                        <div class="text-align-center">
                          <img src="<?php echo (strpos($app['icon'], 'http') === 0 ? '' : '../') . h($app['icon']); ?>" alt="<?php echo h($app['name']); ?>" style="width: 80px; height: 80px; border-radius: 18px; object-fit: cover; margin-bottom: 12px;">
                          <div class="text-color-black text-semibold" style="font-size: 16px; margin-bottom: 6px; font-weight: 600;"><?php echo h($app['name']); ?></div>
                          <div class="text-color-gray text-sm" style="font-size: 13px;"><?php echo h($app['category_name']); ?></div>
                          <div class="text-color-gray text-xs" style="font-size: 12px; margin-top: 4px;">v<?php echo h($app['version']); ?></div>
                        </div>
                      </div>
                    </a>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
            <?php endif; ?>

            <!-- Основные категории с последними приложениями -->
            <?php foreach ($main_categories as $category): ?>
            <?php
              $stmt = $pdo->prepare("
                SELECT a.*, c.name as category_name, s.name as subcategory_name
                FROM apps a
                JOIN categories c ON a.category_id = c.id
                LEFT JOIN subcategories s ON a.subcategory_id = s.id
                WHERE a.category_id = ?
                ORDER BY a.created_at DESC
                LIMIT 10
              ");
              $stmt->execute([$category['id']]);
              $apps = $stmt->fetchAll();
            ?>
            <div class="block">
              <div class="block-title"><?php echo h($category['name']); ?></div>
              <?php if (!empty($apps)): ?>
              <div class="list media-list inset">
                <ul>
                  <?php foreach ($apps as $app): ?>
                  <li>
                    <a href="app.php?id=<?php echo $app['id']; ?>" class="item-link item-content external">
                      <div class="item-media">
                        <img src="<?php echo (strpos($app['icon'], 'http') === 0 ? '' : '../') . h($app['icon']); ?>" alt="<?php echo h($app['name']); ?>" style="width: 60px; height: 60px; border-radius: 14px; object-fit: cover;">
                      </div>
                      <div class="item-inner">
                        <div class="item-title-row">
                          <div class="item-title"><?php echo h($app['name']); ?></div>
                        </div>
                        <div class="item-subtitle">
                          <?php if (!empty($app['subcategory_name'])): ?>
                            <span class="badge color-blue"><?php echo h($app['subcategory_name']); ?></span>
                          <?php endif; ?>
                          v<?php echo h($app['version']); ?> · <?php echo h($app['author']); ?>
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
              <?php else: ?>
              <div class="block block-strong">
                <p class="text-align-center text-color-gray">В этой категории пока нет приложений.</p>
              </div>
              <?php endif; ?>
            </div>
              
              
            <?php endforeach; ?>

            <div class="block block-strong">
              <p class="text-align-center text-color-gray text-sm">
                Контент загружается напрямую из базы данных uStore.
              </p>
            </div>
            </div>

            <!-- Коллекции -->
            <div id="tab-collections" class="tab" data-name="collections">
            <div class="block">
              <div class="block-title">Коллекции</div>
              <?php if (!empty($collections)): ?>
              <div class="row">
                <?php foreach ($collections as $collection): ?>
                <div class="col-50 medium-33 large-25">
                  <a href="collection.php?id=<?php echo $collection['id']; ?>" class="card external">
                    <div class="card-content card-content-padding">
                      <?php if (!empty($collection['cover_image'])): ?>
                        <img src="<?php echo (strpos($collection['cover_image'], 'http') === 0 ? '' : '../') . h($collection['cover_image']); ?>" alt="<?php echo h($collection['name']); ?>" style="width: 100%; height: 120px; object-fit: cover; border-radius: 8px; margin-bottom: 8px;">
                      <?php else: ?>
                        <div style="width: 100%; height: 120px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; font-size: 48px;">📱</div>
                      <?php endif; ?>
                      <div class="text-color-black text-semibold" style="font-size: 16px; margin-bottom: 6px; font-weight: 600;"><?php echo h($collection['name']); ?></div>
                      <?php if (!empty($collection['description'])): ?>
                        <div class="text-color-gray text-sm" style="font-size: 13px; line-height: 1.4; margin-bottom: 4px;"><?php echo h(mb_strimwidth($collection['description'], 0, 60, '…', 'UTF-8')); ?></div>
                      <?php endif; ?>
                      <?php if (isset($collection['apps_count']) && $collection['apps_count'] > 0): ?>
                        <div class="text-color-gray text-xs" style="font-size: 12px; color: rgba(0, 122, 255, 0.8); font-weight: 500;">
                          <?php echo $collection['apps_count']; ?> <?php echo $collection['apps_count'] == 1 ? 'приложение' : ($collection['apps_count'] < 5 ? 'приложения' : 'приложений'); ?>
                        </div>
                      <?php endif; ?>
                    </div>
                  </a>
                </div>
                <?php endforeach; ?>
              </div>
              <?php else: ?>
              <div class="block block-strong">
                <p class="text-align-center text-color-gray">Коллекций пока нет.</p>
              </div>
              <?php endif; ?>
            </div>
            </div>

            <!-- Поиск -->
            <div id="tab-search" class="tab" data-name="search">
            <!-- Поисковая форма -->
            <div class="block block-strong">
              <form method="GET" action="index.php#tab-search" id="search-form">
                <div class="list no-hairlines">
                  <ul>
                    <li>
                      <div class="item-content item-input">
                        <div class="item-inner">
                          <div class="item-input-wrap">
                            <input type="text" name="q" placeholder="Поиск приложений..." value="<?php echo h($search_query); ?>" autocomplete="off">
                            <span class="input-clear-button"></span>
                          </div>
                        </div>
                      </div>
                    </li>
                    <?php if (!empty($categories)): ?>
                    <li>
                      <div class="item-content item-input">
                        <div class="item-inner">
                          <div class="item-input-wrap">
                            <select name="category">
                              <option value="">Все категории</option>
                              <?php foreach ($categories as $category): ?>
                              <option value="<?php echo $category['id']; ?>" <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo h($category['name']); ?>
                              </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                        </div>
                      </div>
                    </li>
                    <?php endif; ?>
                  </ul>
                </div>
                <div class="block">
                  <button type="submit" class="button button-fill">Найти</button>
                </div>
              </form>
            </div>

            <!-- Результаты поиска -->
            <?php if (empty($search_query)): ?>
            <div class="block block-strong">
              <p class="text-align-center text-color-gray">Введите поисковый запрос для поиска приложений</p>
            </div>
            <?php elseif (empty($search_apps)): ?>
            <div class="block block-strong">
              <p class="text-align-center text-color-gray">По вашему запросу "<?php echo h($search_query); ?>" ничего не найдено</p>
            </div>
            <?php else: ?>
            <div class="block">
              <div class="block-title">Найдено: <?php echo count($search_apps); ?></div>
              <div class="list media-list">
                <ul>
                  <?php foreach ($search_apps as $app): ?>
                  <li>
                    <a href="app.php?id=<?php echo $app['id']; ?>" class="item-link item-content external">
                      <div class="item-media">
                        <img src="<?php echo (strpos($app['icon'], 'http') === 0 ? '' : '../') . h($app['icon']); ?>" alt="<?php echo h($app['name']); ?>" style="width: 60px; height: 60px; border-radius: 14px; object-fit: cover;">
                      </div>
                      <div class="item-inner">
                        <div class="item-title-row">
                          <div class="item-title"><?php echo h($app['name']); ?></div>
                        </div>
                        <div class="item-subtitle">
                          <?php echo h($app['category_name']); ?> · v<?php echo h($app['version']); ?> · <?php echo h($app['author']); ?>
                        </div>
                      </div>
                    </a>
                  </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
            <?php endif; ?>
            </div>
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
      // Отключаем автоматическую обработку ссылок для внешних страниц
      externalLinks: 'a.external, a[href*="search.php"], a[href*="app.php"]',
    });

    // Инициализация табов
    app.on('pageInit', function (page) {
      // Табы работают через data-tab атрибуты
    });
    
    // Автоматическое переключение на таб поиска при наличии параметров
    <?php if (!empty($search_query)): ?>
    document.addEventListener('DOMContentLoaded', function() {
      var searchTab = document.querySelector('#tab-search');
      var searchLink = document.querySelector('a[data-tab="#tab-search"]');
      if (searchTab && searchLink) {
        // Убираем активный класс со всех табов и ссылок
        var allTabs = document.querySelectorAll('.tab');
        var allLinks = document.querySelectorAll('.tab-link');
        
        allTabs.forEach(function(tab) {
          tab.classList.remove('tab-active');
        });
        
        allLinks.forEach(function(link) {
          link.classList.remove('tab-link-active');
        });
        
        // Активируем таб поиска
        searchTab.classList.add('tab-active');
        searchLink.classList.add('tab-link-active');
      }
    });
    <?php endif; ?>
    
    // Обработка формы поиска
    document.addEventListener('DOMContentLoaded', function() {
      var searchForm = document.getElementById('search-form');
      if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
          // Форма отправится нормально, переключение на таб произойдет через PHP
        });
      }
    });

    // Обработка кликов по табам - только для элементов с классом tab-link и data-tab
    document.addEventListener('click', function(e) {
      var clickedElement = e.target;
      var clickedLink = clickedElement.closest('a');
      
      // Если это не ссылка, не обрабатываем
      if (!clickedLink) {
        return;
      }
      
      var href = clickedLink.getAttribute('href');
      
      // Если это внешняя ссылка (search.php, app.php или с классом external), обрабатываем явно
      if (href && (href.includes('search.php') || href.includes('app.php') || clickedLink.classList.contains('external'))) {
        // Используем явный переход для гарантии работы
        e.preventDefault();
        e.stopPropagation();
        window.location.href = href;
        return;
      }
      
      // Обрабатываем только элементы с классом tab-link
      if (clickedLink.classList.contains('tab-link')) {
        var targetTab = clickedLink.getAttribute('data-tab');
        
        // Обрабатываем только ссылки на табы (с data-tab и href начинается с #)
        if (targetTab && href && (href === '#' || href.startsWith('#'))) {
          e.preventDefault();
          e.stopPropagation();
          
          // Убираем активный класс со всех табов и ссылок
          var allTabs = document.querySelectorAll('.tab');
          var allLinks = document.querySelectorAll('.tab-link');
          
          allTabs.forEach(function(tab) {
            tab.classList.remove('tab-active');
          });
          
          allLinks.forEach(function(link) {
            link.classList.remove('tab-link-active');
          });
          
          // Добавляем активный класс к выбранному табу и ссылке
          var targetTabEl = document.querySelector(targetTab);
          if (targetTabEl) {
            targetTabEl.classList.add('tab-active');
            clickedLink.classList.add('tab-link-active');
          }
        }
      }
      // Все остальные ссылки работают нормально без перехвата
    });

    // Поддержка темной темы
    function initDarkTheme() {
      var isDark = false;
      
      // Проверяем сохраненную настройку
      if (localStorage.getItem('darkTheme') === 'true') {
        isDark = true;
      } else if (localStorage.getItem('darkTheme') === null) {
        // Если настройка не сохранена, проверяем системную тему
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
          isDark = true;
        }
      }
      
      // Применяем тему
      if (isDark) {
        app.root.addClass('theme-dark');
      } else {
        app.root.removeClass('theme-dark');
      }
      
      return isDark;
    }

    // Инициализация темы при загрузке
    initDarkTheme();

    // Слушаем изменения системной темы
    if (window.matchMedia) {
      window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
        if (localStorage.getItem('darkTheme') === null) {
          if (e.matches) {
            app.root.addClass('theme-dark');
          } else {
            app.root.removeClass('theme-dark');
          }
        }
      });
    }

    // Переключение темы (можно добавить кнопку в настройки)
    window.toggleDarkTheme = function() {
      var isDark = app.root.hasClass('theme-dark');
      if (isDark) {
        app.root.removeClass('theme-dark');
        localStorage.setItem('darkTheme', 'false');
      } else {
        app.root.addClass('theme-dark');
        localStorage.setItem('darkTheme', 'true');
      }
    };
  </script>
</body>
</html>
