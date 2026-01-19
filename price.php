<?php
require_once 'config.php';

$stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY category, sort_order");
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

$consultations = [];
$biorevitalization = [];
$contour_plasty = [];
$other_injections = [];

foreach ($services as $service) {
    $title_lower = mb_strtolower($service['title'], 'UTF-8');
    
    if ($service['category'] === 'consultation') {
        $consultations[] = $service;
    }
    elseif ($service['category'] === 'injection') {
        if (strpos($title_lower, 'биоревитализация') !== false || 
            strpos($title_lower, 'биоревитал') !== false) {
            $biorevitalization[] = $service;
        }
        elseif (strpos($title_lower, 'контурная пластика') !== false || 
                strpos($title_lower, 'контурн') !== false ||
                strpos($title_lower, 'филлер') !== false ||
                strpos($title_lower, 'губ') !== false ||
                strpos($title_lower, 'носогуб') !== false) {
            $contour_plasty[] = $service;
        }
        else {
            $other_injections[] = $service;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Прайс-лист Lumiere Clinic</title>
  <link rel="stylesheet" href="css/normalize.css" />
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="css/price.css" />
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
</head>
<body>
  <header class="header" id="header">
    <div class="container header__container">
      <div class="header__wrapper">
        <a href="index.php" class="header__logo">
          <img class="header__logo-img" src="img/header__logo.svg" alt="Логотип клиники">
        </a>
        <button class="header__burger btn-reset" type="button" aria-label="Открыть меню">
          <span class="header__burger-line"></span>
          <span class="header__burger-line"></span>
          <span class="header__burger-line"></span>
        </button>
        <nav class="header__nav">
          <ul class="header__nav-list list-reset">
            <li class="header__nav-item">
              <a class="header__nav-link" href="index.php#procedures">Услуги</a>
            </li>
            <li class="header__nav-item">
              <a class="header__nav-link" href="price.php">Прайс</a>
            </li>
            <li class="header__nav-item">
              <a class="header__nav-link" href="index.php#doctors">Врачи</a>
            </li>
            <li class="header__nav-item">
              <a class="header__nav-link" href="index.php#contacts">Адреса</a>
            </li>
            <li class="header__nav-item">
              <a class="header__nav-link" href="index.php#about">Отзывы</a>
            </li>
            <li class="header__nav-item">
              <a class="header__nav-link" href="index.php#aboutclinic">О клинике</a>
            </li>
          </ul>
          <div class="header__mobile-contacts">
            <div class="header__mobile-tel">
              <a class="header__mobile-tel-link" href="tel:+79280127902">+7 (928) 012-79-02</a>
            </div>
            <div class="header__mobile-record">
              <a class="header__mobile-record-btn" href="index.php#consultation">Записаться онлайн</a>
            </div>
          </div>
        </nav>
        <div class="header__contacts">
          <div class="header__tel">
            <a class="header__tel-link" href="tel:+79280127902">+7 (928) 012-79-02</a>
          </div>
          <div class="header__record">
            <a class="header__record-btn" href="index.php#consultation">Записаться онлайн</a>
          </div>
        </div>
      </div>
    </div>
  </header>
  <main>
    <section class="pricelist">
      <div class="container pricelist__container">
        <div class="pricelist__wrapper">
          <h2 class="pricelist__title">LU</h2>
          <p class="pricelist__desc">ПРАЙС-ЛИСТ Lumiere Clinic</p>
        </div>
      </div>
    </section>
    <section class="priceconsultation" id="priceconsultation">
      <div class="container priceconsultation__container">
        <div class="priceconsultation__wrapper">
          <p class="priceconsultation__desc">#1. Консультация врача</p>
          <h2 class="priceconsultation__title">Решение любой проблемы всегда начинается с консультации</h2>
          <p class="priceconsultation__desc">Опытные специалисты Lumiere Clinic проведут анализ состояния кожи, дадут рекомендации и составят персональный план омоложения</p>
          <a class="priceconsultation__link" href="index.php#consultation">Записаться</a>
        </div>
        <div class="priceconsultation-images">
          <img class="priceconsultation-image" src="img/price1.png" alt="Консультация врача">
        </div>
      </div>
      <div class="priceconsultation__tablet" id="prices-container">
        <?php if (!empty($consultations)): ?>
        <div class="price-category">
          <div class="price-category__title">Консультации врачей</div>
          <table class="price-table">
            <thead>
              <tr>
                <th class="price-table__header price-table__service">Услуга</th>
                <th class="price-table__header price-table__duration">Длительность</th>
                <th class="price-table__header price-table__price">Цена</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($consultations as $service): ?>
              <tr class="price-table__row">
                <td class="price-table__cell price-table__service">
                  <strong><?= htmlspecialchars($service['title']) ?></strong>
                  <?php if ($service['description']): ?>
                    <div style="margin-top: 8px; color: #666; font-size: 14px;">
                      <?= htmlspecialchars($service['description']) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="price-table__cell price-table__duration"><?= htmlspecialchars($service['duration']) ?></td>
                <td class="price-table__cell price-table__price"><?= htmlspecialchars($service['price']) ?> руб.</td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="no-services" style="text-align: center; padding: 40px; color: #999;">
            Нет услуг в данном разделе
          </div>
        <?php endif; ?>
      </div>
      <div class="container priceconsultation__container">
        <div class="priceconsultation__wrapper">
          <p class="priceconsultation__desc">#2. Инъекции биоревитализации</p>
          <h2 class="priceconsultation__title">Биоревитализация – основа молодости и здоровья кожи</h2>
          <p class="priceconsultation__desc">Самая эффективная процедура для глубокого увлажнения кожи, восстанавливает ее структуру и запускает процессы естественного омоложения. В Lumiere Clinic мы используем только препараты с доказанной эффективностью.</p>
          <a class="priceconsultation__link" href="index.php#consultation">Записаться</a>
        </div>
        <div class="priceconsultation-images">
          <img class="priceconsultation-image" src="img/price2.png" alt="Биоревитализация">
        </div>
      </div>
      <div class="priceconsultation__tablet" id="biorevitalization-container">
        <?php if (!empty($biorevitalization)): ?>
        <div class="biorevitalization-category">
          <div class="biorevitalization-category__title">Биоревитализация и увлажнение</div>
          <table class="biorevitalization-table">
            <thead>
              <tr>
                <th class="biorevitalization-table__header biorevitalization-table__service">Процедура</th>
                <th class="biorevitalization-table__header biorevitalization-table__duration">Длительность</th>
                <th class="biorevitalization-table__header biorevitalization-table__price">Стоимость</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($biorevitalization as $service): ?>
              <tr class="biorevitalization-table__row">
                <td class="biorevitalization-table__cell biorevitalization-table__service">
                  <strong><?= htmlspecialchars($service['title']) ?></strong>
                  <?php if ($service['description']): ?>
                    <div style="margin-top: 8px; color: #666; font-size: 14px;">
                      <?= htmlspecialchars($service['description']) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="biorevitalization-table__cell biorevitalization-table__duration"><?= htmlspecialchars($service['duration']) ?></td>
                <td class="biorevitalization-table__cell biorevitalization-table__price"><?= htmlspecialchars($service['price']) ?> руб.</td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="no-services" style="text-align: center; padding: 40px; color: #999;">
            Нет услуг в данном разделе
          </div>
        <?php endif; ?>
      </div>
      <div class="container priceconsultation__container">
        <div class="priceconsultation__wrapper">
          <p class="priceconsultation__desc">#3. Моделирование объемов</p>
          <h2 class="priceconsultation__title">Контурная пластика лица — искусство естественных линий</h2>
          <p class="priceconsultation__desc">Контурная пластика лица мягко моделирует объемы и восстанавливает баланс черт, возвращая лицу гармонию без хирургии.</p>
          <a class="priceconsultation__link" href="index.php#consultation">Записаться</a>
        </div>
        <div class="priceconsultation-images">
          <img class="priceconsultation-image" src="img/price4.png" alt="Контурная пластика">
        </div>
      </div>
      <div class="priceconsultation__tablet" id="contour-plasty-container">
        <?php if (!empty($contour_plasty)): ?>
        <div class="biorevitalization-category">
          <div class="biorevitalization-category__title">Контурная пластика и моделирование</div>
          <table class="biorevitalization-table">
            <thead>
              <tr>
                <th class="biorevitalization-table__header biorevitalization-table__service">Процедура</th>
                <th class="biorevitalization-table__header biorevitalization-table__duration">Длительность</th>
                <th class="biorevitalization-table__header biorevitalization-table__price">Стоимость</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($contour_plasty as $service): ?>
              <tr class="biorevitalization-table__row">
                <td class="biorevitalization-table__cell biorevitalization-table__service">
                  <strong><?= htmlspecialchars($service['title']) ?></strong>
                  <?php if ($service['description']): ?>
                    <div style="margin-top: 8px; color: #666; font-size: 14px;">
                      <?= htmlspecialchars($service['description']) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="biorevitalization-table__cell biorevitalization-table__duration"><?= htmlspecialchars($service['duration']) ?></td>
                <td class="biorevitalization-table__cell biorevitalization-table__price"><?= htmlspecialchars($service['price']) ?> руб.</td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="no-services" style="text-align: center; padding: 40px; color: #999;">
            Нет услуг в данном разделе
          </div>
        <?php endif; ?>
      </div>
      <?php if (!empty($other_injections)): ?>
      <div class="container priceconsultation__container">
        <div class="priceconsultation__wrapper">
          <p class="priceconsultation__desc">#4. Другие инъекционные процедуры</p>
          <h2 class="priceconsultation__title">Дополнительные услуги</h2>
          <p class="priceconsultation__desc">Профессиональные инъекционные методики для решения различных эстетических задач.</p>
          <a class="priceconsultation__link" href="index.php#consultation">Записаться</a>
        </div>
        <div class="priceconsultation-images">
          <img class="priceconsultation-image" src="img/price1.png" alt="Консультация врача">
        </div>
      </div>
      <div class="priceconsultation__tablet">
        <div class="biorevitalization-category">
          <div class="biorevitalization-category__title">Другие инъекционные процедуры</div>
          <table class="biorevitalization-table">
            <thead>
              <tr>
                <th class="biorevitalization-table__header biorevitalization-table__service">Процедура</th>
                <th class="biorevitalization-table__header biorevitalization-table__duration">Длительность</th>
                <th class="biorevitalization-table__header biorevitalization-table__price">Стоимость</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($other_injections as $service): ?>
              <tr class="biorevitalization-table__row">
                <td class="biorevitalization-table__cell biorevitalization-table__service">
                  <strong><?= htmlspecialchars($service['title']) ?></strong>
                  <?php if ($service['description']): ?>
                    <div style="margin-top: 8px; color: #666; font-size: 14px;">
                      <?= htmlspecialchars($service['description']) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="biorevitalization-table__cell biorevitalization-table__duration"><?= htmlspecialchars($service['duration']) ?></td>
                <td class="biorevitalization-table__cell biorevitalization-table__price"><?= htmlspecialchars($service['price']) ?> руб.</td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>
    </section>
  </main>
  <footer class="footer">
    <div class="container footer__container">
      <div class="footer__wrapper">
        <nav class="footer__nav">
          <ul class="footer__nav-list">
            <li class="footer__nav-item">
              <h3 class="footer__nav-title">Разделы сайта</h3>
            </li>
            <li class="footer__nav-item">
              <a href="index.php#procedures" class="footer__nav-link">Процедуры</a>
            </li>
            <li class="footer__nav-item">
              <a href="price.php" class="footer__nav-link">Прайс</a>
            </li>
            <li class="footer__nav-item">
              <a href="index.php#doctors" class="footer__nav-link">Врачи</a>
            </li>
            <li class="footer__nav-item">
              <a href="index.php#aboutclinic" class="footer__nav-link">О клинике</a>
            </li>
            <li class="footer__nav-item">
              <a href="index.php#about" class="footer__nav-link">Отзывы</a>
            </li>
          </ul>
          <ul class="footer__nav-list">
            <li class="footer__nav-item">
              <h3 class="footer__nav-title">Процедуры</h3>
            </li>
            <li class="footer__nav-item">
              <p class="footer__nav-desc">Биоревитализация</p>
            </li>
            <li class="footer__nav-item">
              <p class="footer__nav-desc">Лечение постакне</p>
            </li>
            <li class="footer__nav-item">
              <p class="footer__nav-desc">Ботулинотерапия</p>
            </li>
            <li class="footer__nav-item">
              <p class="footer__nav-desc">Лазерная шлифовка</p>
            </li>
          </ul>
          <ul class="footer__nav-list">
            <li class="footer__nav-item">
              <h3 class="footer__nav-title">Информация</h3>
            </li>
            <li class="footer__nav-item">
              <a href="tel:+79280127902" class="footer__nav-link">+7 (928) 012-79-02</a>
            </li>
            <li class="footer__nav-item">
              <a href="mailto:info@lumiereclinic.ru" class="footer__nav-link">info@lumiereclinic.ru</a>
            </li>
            <li class="footer__nav-item">
              <a href="privacy-policy.html" class="footer__nav-link">Политика конфиденциальности</a>
            </li>
            <li class="footer__nav-item">
              <a href="#" class="footer__nav-link">Информация об оплате</a>
            </li>
            <li class="footer__nav-item">
              <a href="#" class="footer__nav-link">Документы</a>
            </li>
          </ul>
        </nav>
        <div class="footer__info">
          <img class="footer__info-img" src="img/header__logo.svg" alt="Lumiere Clinic">
          <div class="footer__info-address">
            <p class="footer__info-address-desc">© Lumiere Clinic, 2025. Все права защищены</p>
            <p class="footer__info-address-desc">График работы: ежедневно 9:00-22:00</p>
            <p class="footer__info-address-desc">ООО Lumiere Clinic, лицензия Л041-01137-77/00326972</p>
            <p class="footer__info-address-desc">ООО Премия Ставрополь, лицензия Л041-01137-77/01039912</p>
          </div>
        </div>
      </div>
    </div>
  </footer>
  <script src="js/script.js"></script>
</body>
</html>