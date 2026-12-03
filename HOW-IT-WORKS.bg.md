# Как работи кодът (за подготовка за интервю)

Този файл обяснява проекта стъпка по стъпка: какво прави всяка част, кои
hooks са използвани и **защо**, как работи валидацията и как се записват
данните. Пътищата са спрямо `wp-content/`.

Проектът има две части:

1. **Child тема `storefront-child-demo`** – промени във вида и поведението на магазина.
2. **Плъгин `bg-invoice-fields`** – данни за фактура към поръчката.

---

## 0. Основни понятия (за да се говори уверено)

- **Hook** – точка в кода на WordPress/WooCommerce, към която можем да
  „закачим“ своя функция. *Action* (`add_action`) изпълнява код на дадено
  място. *Filter* (`add_filter`) получава стойност, променя я и я връща.
  Така променяме поведението, без да редактираме чужд код.
- **Child тема** – тема, която наследява родителската (Storefront). Родителят
  се обновява, без да губим промените си. Затова нищо в Storefront и
  WooCommerce не е редактирано.
- **Template override** – WooCommerce търси шаблон първо в
  `тема/woocommerce/...` и чак после в собствената си папка. Копирането на
  файл там е правилният начин да се смени HTML.
- **HPOS** (High-Performance Order Storage) – WooCommerce пази поръчките в
  собствени таблици (`wc_orders`, `wc_orders_meta`), а не като постове. Код,
  който чете `get_post_meta()` за поръчка, се чупи. Затова навсякъде ползвам
  `WC_Order` CRUD методите (`get_meta`, `update_meta_data`, `save`), които
  работят и в двата режима.
- **Блоков и класически checkout** – новите WooCommerce магазини ползват
  Checkout *блок* (React, данни през Store API). Старият е shortcode
  `[woocommerce_checkout]` (PHP шаблони). Двата работят с различни hooks,
  затова плъгинът има по една класа за всеки.

---

## 1. Child темата

### 1.1 `functions.php` и `inc/setup.php`

`functions.php` само дефинира константи (`SCDEMO_VERSION`, `SCDEMO_DIR`,
`SCDEMO_URI`) и зарежда файловете от `inc/`. Файловете, които ползват
WooCommerce, се зареждат само ако WooCommerce е активен – иначе темата няма
да счупи сайта, ако плъгинът се изключи.

`style.css` в child тема се зарежда от Storefront (родителят вече
добавя стила на child темата), затова няма втори `wp_enqueue_style` за него.

`inc/setup.php`:

| Hook | Какво прави | Защо |
|---|---|---|
| `after_setup_theme` | зарежда текстовия домейн | преводите на темата |
| `storefront_setting_default_values` (filter) | подава подразбиращи се цветове | цветовете се сменят от код, без ръчно настройване в Customizer |
| `wp_enqueue_scripts` приоритет 20 → `wp_dequeue_style('storefront-fonts')` | маха Google Fonts | по-бързо зареждане, без заявка към трета страна (и GDPR) |
| `storefront_credit_link` (filter) → `__return_false` | маха реклама на Storefront във футъра | чист вид |

Приоритет 20 е важен: махаме стила **след** като родителят го е добавил.

### 1.2 Процентен етикет за намаление (`inc/sale-badge.php` + 2 шаблона)

- WooCommerce показва „Sale!“. Ние показваме „-25%“.
- Двата шаблона `woocommerce/loop/sale-flash.php` (списък) и
  `woocommerce/single-product/sale-flash.php` (страница на продукт) са
  копия на оригиналите, с една промяна: вместо `Sale!` извикват
  `scdemo_get_sale_label( $product )`. Така е и в двата изгледа.
- `scdemo_calculate_discount()` смята `(редовна − промо) / редовна × 100`,
  закръглено.
- За **вариационен продукт** взимаме най-голямата отстъпка между
  вариациите и показваме „До -19%“.
- Филтър `scdemo_sale_percentage` позволява друг код да промени числото.

### 1.3 Лента „Остават ти X € до безплатна доставка“ (`inc/free-shipping.php`)

Най-сложната част на темата. Стъпки:

1. **Откъде идва прагът?** `scdemo_get_free_shipping_rule()` взима
   доставъчната зона, която съвпада с адреса на клиента
   (`WC_Shipping_Zones::get_zone_matching_package`), и търси в нея метод
   „Безплатна доставка“ с условие „минимална сума“ (`min_amount` или
   `either`). Ако има няколко, взима най-ниския праг. Нищо не е записано
   твърдо в кода. Има филтър `scdemo_free_shipping_rule` за подмяна или за
   скриване на лентата (`null`).
2. **Колко е в количката?** `scdemo_get_free_shipping_cart_amount()` повтаря
   логиката на `WC_Shipping_Free_Shipping::is_available()`: междинна сума,
   минус отстъпките (освен ако методът е настроен да ги игнорира). Важно е
   лентата и WooCommerce да смятат еднакво – иначе лентата ще казва „безплатна“,
   а доставката ще се таксува.
3. **Класическа количка:** `woocommerce_before_cart_table` (action) печата лентата.
4. **Блокова количка:** там няма PHP hook за вътрешността. Ползвам filter
   `render_block_woocommerce/cart`, който дава HTML-а на блока, и добавям
   лентата преди него. Количката се обновява без презареждане (React), затова
   `assets/js/free-shipping-bar.js` се абонира с `wp.data.subscribe` за
   хранилището `wc/store/cart` и преизчислява лентата при всяка промяна.
   Скриптът зарежда превода и данните за валутата от `window.scdemoFreeShipping`
   (подадени с `wp_add_inline_script`) и от самото хранилище (Store API връща
   сумите в най-малката единица, затова `toMajor()` ги превръща в евро).
5. **Стилове/скриптове само на страницата на количката** – `wp_enqueue_scripts`
   проверява `is_cart()`, затова другите страници не зареждат нищо излишно.
6. **`woocommerce_package_rates` (приоритет 100)** – когато безплатната доставка
   е достъпна, махаме платените методи (освен „вземане от място“).
   *Защо:* ако клиентът вече е избрал куриера за 5,90 €, WooCommerce
   го запазва, дори количката да мине прага. Лентата казва „безплатна“, а
   в сумата стои доставка. Поведението се изключва с филтър
   `scdemo_hide_paid_rates_when_free`.

### 1.4 Блок „доверие“ (`inc/trust-badges.php`)

- `woocommerce_after_add_to_cart_form` (action) – печата списък под бутона
  „Добави в количката“.
- Текстовете са общи (доставка, връщане, плащане при доставка) и минават през
  филтър `scdemo_trust_badges`, така че се сменят без редакция на темата.
- Иконите са вградени SVG. Тъй като ги печатаме като HTML, минават през
  `wp_kses` със **списък на разрешените тагове и атрибути**
  (`scdemo_svg_allowed_html()`) – това е „escape при изход“ за SVG.
- CSS се зарежда само на страница на продукт (`is_product()`).

---

## 2. Плъгинът `bg-invoice-fields`

### 2.1 Структура

```
bg-invoice-fields.php        входна точка: заглавие, константи, HPOS декларация
includes/class-plugin.php    свързва всичко (bootstrap)
includes/class-fields.php    имена/ключове на полетата (едно място за истина)
includes/class-settings.php  страница с настройки
includes/class-validator.php валидация и нормализиране (чисти функции)
includes/class-order-data.php четене/запис към поръчката (CRUD)
includes/class-block-checkout.php   блоков checkout
includes/class-classic-checkout.php класически checkout
includes/class-order-admin.php      екран на поръчката в админа
includes/class-order-display.php    имейли и страници на поръчката
templates/                   шаблони (могат да се презапишат от темата)
```

Идеята е **едно задължение на клас**. Валидацията не знае нищо за checkout,
затова трите места (блок, класически, админ) ползват **едни и същи правила**.

### 2.2 Стартиране (`bg-invoice-fields.php`, `class-plugin.php`)

1. **`before_woocommerce_init`** → `FeaturesUtil::declare_compatibility()` за
   `custom_order_tables` (HPOS) и `cart_checkout_blocks`. Без това WooCommerce
   показва предупреждение „несъвместим плъгин“ в админа.
2. **`plugins_loaded`** → `Plugin::init()`. Ако WooCommerce не е зареден, не
   прави нищо (плъгинът не чупи сайта).
3. Текстовият домейн се зарежда на `init` с приоритет **-1**, защото
   WooCommerce регистрира полетата на `woocommerce_init` (в `init`, приоритет 0)
   и там вече ни трябват преведените етикети. Това е нещо, което лесно се
   пропуска.
4. `Order_Admin` и `Order_Display` се регистрират **винаги**, а
   `Block_Checkout` и `Classic_Checkout` – само ако функцията е включена от
   настройките. Така, ако изключиш полетата, старите поръчки пак показват
   данните си.

### 2.3 Как се съхраняват данните

Всяко поле е мета на поръчката. Ключът се строи в `Fields::meta_key()`:

```
_wc_other/bg-invoice-fields/eik
```

Това е форматът, в който самият WooCommerce записва допълнителните полета на
блоковия checkout (`_wc_other/{namespace}/{id}`). Като ползвам същия формат и в
класическия checkout, **и двата записват на едно и също място** и останалият код
(админ, имейли) не трябва да знае през кой checkout е минала поръчката.

Всичко минава през `Order_Data` и `WC_Order`:

```php
$order->update_meta_data( $key, $value );
$order->save();
```

Така работи и с HPOS (таблица `wp_wc_orders_meta`), и със стария режим
(`wp_postmeta`). Никога не пиша SQL и не викам `update_post_meta()` за поръчка.

`Order_Data::set()` има и правило за чистота: ако клиентът **не** иска фактура,
всички данни за фирма се трият. Така поръчка не остава със „забравен“ ЕИК, ако
някой е попълнил полетата и после е махнал отметката.

### 2.4 Валидация (`class-validator.php`)

Правилата са в `Validator` като чисти статични функции:

| Поле | Правило | Регулярен израз |
|---|---|---|
| ЕИК | точно 9 или 13 цифри | `^(\d{9}\|\d{13})$` |
| ДДС номер | `BG` + 9 или 10 цифри | `^BG\d{9,10}$` |
| Фирма, МОЛ, адрес | задължителни, само ако има фактура | – |
| ДДС номер | по избор, но ако е попълнен – валиден | – |

- **Нормализиране:** `normalize_eik()` маха всички интервали
  (`123 456 789` → `123456789`); `normalize_vat()` ги маха и прави главни букви
  (`bg 123456789` → `BG123456789`). Така клиентът не се наказва за форматиране.
- **Sanitize преди validate:** `Validator::sanitize()` пуска всяка стойност през
  `sanitize_text_field` и нормализира. Масиви и обекти се отхвърлят. Това е
  „sanitize при вход“.
- **Валидира се само при поискана фактура** – полетата са задължителни единствено
  когато отметката е сложена (`Validator::validate()` излиза веднага, ако не е).
- Проверката е само по **формат**. Контролната цифра на ЕИК и справка в
  Търговския регистър не са направени (споменато като ограничение в README).

### 2.5 Блоков checkout (`class-block-checkout.php`)

Използва **Additional Checkout Fields API**.

1. На `woocommerce_init` (документираното място) викаме
   `woocommerce_register_additional_checkout_field()` шест пъти: отметката и
   петте полета. Всички са с `location => 'order'` (секцията „Допълнителна
   информация за поръчката“).
2. WooCommerce сам рендерира полетата в блока, сам ги валидира в Store API и
   сам ги записва в поръчката.
3. **Условно показване без собствен JavaScript.** Опциите `hidden` и
   `required` приемат **JSON Schema** правила. Например „скрий полето, когато
   отметката не е сложена“:

   ```php
   'hidden' => array( 'checkout' => array( 'properties' => array(
       'additional_fields' => array( 'properties' => array(
           'bg-invoice-fields/wants-invoice' => array( 'not' => array( 'const' => true ) ),
       ) ),
   ) ) ),
   ```

   Същото правило се оценява **в браузъра** (показва/скрива полето) и
   **на сървъра** (не изисква скрито поле). Затова не може да се заобиколи с
   ръчно изпратена заявка.
4. `validate_callback` за ЕИК и ДДС номер връща `true` или `WP_Error`. Извиква
   се само за попълнено и видимо поле. `sanitize_callback` чисти стойността.
5. `attributes` – само `maxLength`. Опитах `autocomplete`/`autocapitalize`, но в
   WooCommerce 11.3 те стигат до React с малки букви и дават предупреждения
   „Invalid DOM property“ в конзолата, затова ги махнах.
6. **Чистене на остатъци:** `woocommerce_store_api_checkout_update_order_from_request`
   (action) се изпълнява след като WooCommerce е записал полетата. Ако фактура не
   е поискана, трием данните за фирма (`Order_Data::clear_details()`). Нужно е,
   защото WooCommerce чисти скритите полета само при включена експериментална
   функция.

### 2.6 Класически checkout (`class-classic-checkout.php`)

Три hooks в реда на потока:

1. **`woocommerce_after_checkout_billing_form`** → `render_fields()` печата
   отметката и полетата (с `woocommerce_form_field()`, за да изглеждат като
   останалите). Полетата са в `<div hidden>`; малък скрипт
   (`assets/js/classic-checkout.js`, чист JS, без jQuery) сменя атрибута
   `hidden` според отметката. Сървърът рендерира правилното начално състояние,
   скриптът само реагира на промяна. Скриптът се добавя от самия render
   callback, така че се зарежда само на страницата с касата.
2. **`woocommerce_after_checkout_validation`** → `validate()`. Получава `$errors`
   (`WP_Error`); всичко, което добавим, спира поръчката и се показва над формата.
3. **`woocommerce_checkout_create_order`** → `save()` записва данните към новата
   поръчка (WooCommerce я записва след това).

**Nonce:** тук нямам собствен nonce, защото `WC_Checkout::process_checkout()`
проверява `woocommerce-process-checkout-nonce` **преди** да извика тези hooks.
Затова в `get_posted_data()` има коментар и `phpcs:disable` само за този
ред, с обяснение – не е забравена проверка, а е вече направена.

### 2.7 Админ екран на поръчката (`class-order-admin.php`)

- **`woocommerce_admin_order_data_after_billing_address`** → `render()`
  добавя блока „Данни за фактура“ в колоната „Фактуриране“. Структурата
  `div.address` (за гледане) и `div.edit_address` (форма) е същата като в
  WooCommerce, затова съществуващата иконка с молив превключва и двата без наш
  JavaScript.
- **`woocommerce_process_shop_order_meta`** (приоритет 20) → `save()` записва
  промените. Проверките в този ред:
  1. **nonce** (`bgif_save_order_invoice`) – иначе излиза;
  2. **права** `edit_shop_orders` – иначе излиза;
  3. sanitize → `Validator::validate()`;
  4. при грешка **нищо не се записва** и грешката се показва през
     `WC_Admin_Meta_Boxes::add_error()` (червената лента на WooCommerce);
  5. при успех `Order_Data::set()` + `$order->save()`.
- `woocommerce_admin_shipping_fields` (filter) – WooCommerce сам показва
  допълнителните полета в колоната „Доставка“; ние ги показваме при „Фактуриране“,
  затова махаме дубликата.
- Работи и с HPOS, и със стария екран: `save()` приема втори параметър
  `$order` (HPOS го подава) или го взима с `wc_get_order()`.

### 2.8 Имейли и страници на поръчката (`class-order-display.php`)

- **`woocommerce_email_customer_details`** (приоритет 25) – печата данните във
  **всички** имейли за поръчка (към клиента и към админа), HTML и обикновен текст.
- **`woocommerce_order_details_after_customer_details`** – същото на страницата
  „Поръчката е получена“ и в „Моят профил → Поръчка“.
- Изходът минава през `wc_get_template()` с папка по подразбиране в плъгина
  и подпапка `bg-invoice-fields/` в темата за презаписване – точно като
  шаблоните на WooCommerce.
- Филтър `bgif_invoice_rows` позволява друг код да променя редовете.
- Всеки шаблон ескейпва с `esc_html()`.

### 2.9 Настройки (`class-settings.php`)

- Страница **WooCommerce → Полета за фактура**, с `add_submenu_page` и
  capability `manage_woocommerce` (мениджърът на магазина я има, не само
  администраторът).
- **Settings API:** `register_setting` (с `sanitize_callback`),
  `add_settings_section`, `add_settings_field`. Формата праща към
  `options.php`; `settings_fields()` печата nonce и скритите полета.
  `options.php` по подразбиране иска `manage_options`, затова филтърът
  `option_page_capability_bgif-settings` връща `manage_woocommerce`.
- Всички настройки са един масив в опцията `bgif_settings`. `sanitize()` е
  **whitelist**: взима само познатите ключове, останалото се изхвърля.
- Празен етикет = използва се преведеният по подразбиране
  (`get_label()`). Ако полетата са изключени, данните на стари поръчки
  остават видими.

### 2.10 Деинсталиране (`uninstall.php`)

Трие само опцията `bgif_settings`. Данните към поръчките не се пипат –
това са бизнес данни (фактури), които не бива да изчезват при изтриване на
плъгина.

---

## 3. Сигурност – какво да кажа накратко

- **Вход:** `sanitize_text_field` + нормализиране в `Validator::sanitize()`;
  масивите се отхвърлят; настройките минават през whitelist.
- **Изход:** `esc_html`, `esc_attr`, `esc_url`; за SVG – `wp_kses` със
  списък на разрешеното.
- **Nonce:** собствен на админ формата; на касата – този на WooCommerce;
  Settings API – `settings_fields()`.
- **Права:** `edit_shop_orders` за запис на поръчка, `manage_woocommerce` за
  настройките.
- **Директен достъп:** във всеки файл е `defined( 'ABSPATH' ) || exit;`.
- **Валидацията е на сървъра.** Скриването на полета в браузъра е само удобство
  – правилата се оценяват и в Store API.

## 4. Преводи

- Низовете са на английски в кода, а в `languages/` стои `bg_BG` превод.
  `.pot` е шаблонът, `.po` е преводът, `.mo` е компилираният файл.
- Генерират се с WP-CLI: `wp i18n make-pot`, `wp i18n make-mo`.
- Преводачески коментари (`/* translators: ... */`) стоят пред низове с `%s`.

## 5. Стандарти и качество

- `phpcs.xml.dist` настройва **WordPress Coding Standards** и
  **PHPCompatibilityWP** (проверка за съвместимост с PHP 8.0+).
- Префикси за всичко глобално: функции `scdemo_`, хукове и опции `bgif_`,
  namespace `BG_Invoice_Fields`. Така не се сблъскваме с други плъгини.
- Изключенията в кода (`phpcs:ignore`) са малко и всяко е с обяснение защо.

## 6. Възможни въпроси от интервюто (кратки отговори)

- **Защо не редактира Storefront?** При обновяване промените се губят.
  Child тема, hooks и template override са поддържаният начин.
- **Защо `WC_Order` методи, а не `get_post_meta`?** HPOS: поръчките не са
  постове. CRUD API работи и в двата режима.
- **Как се проверява, че не се заобикаля валидацията?** Правилата са и на
  сървъра: Store API за блока, `woocommerce_after_checkout_validation` за
  класическия checkout, `Validator::validate()` в админа. Браузърът е само удобство.
- **Защо отделен `Validator` без WooCommerce?** Една реализация за три места;
  лесно се тества.
- **Какво липсва?** Автоматични тестове (проверката е ръчна и през WP-CLI),
  проверка на контролната цифра на ЕИК, проверка на други версии на
  WooCommerce/WordPress/PHP освен използваните.
