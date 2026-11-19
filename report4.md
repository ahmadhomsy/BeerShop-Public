# تقرير تنفيذ المتطلب الرابع: المعالجة غير المتزامنة والتحديثات اللحظية
# Requirement 4 Implementation Report: Asynchronous Queues & Real-Time Updates

---

## 1. نظرة عامة والهدف الأكاديمي (Executive Summary & Objectives)

يهدف المتطلب الرابع إلى تحقيق مبدأين أساسيين في هندسة البرمجيات الحديثة للأنظمة الموزعة:
1. **المعالجة غير المتزامنة (Asynchronous Background Processing):** نقل العمليات البطيئة والخدمات الخارجية (مثل إرسال رسائل البريد الإلكتروني) خارج دورة استجابة الـ HTTP (Request/Response Lifecycle)، ونشر الأحداث في طابور رسائل موثوق (**RabbitMQ**) ليتولى معالجتها عامل مستقل (**Queue Worker**) دون إبقاء المستخدم قيد الانتظار.
2. **التحديثات اللحظية المباشرة (Real-Time WebSockets):** إعلام شاشات المستخدمين (المسؤول، التاجر، الزبون) لحظياً بأي تغيير في حالة الطلب أو إنشاء طلب جديد عبر قنوات **WebSockets** مشفرة ومصرحة ذاتياً عبر خادم **Soketi** محلي داخل بيئة Docker دون الحاجة لأي خدمات سحابية خارجية (Zero-SaaS / 100% Self-Hosted).
3. **ضمان عدم ضياع الرسائل (Durability & DLQ):** الحفاظ على سلامة الرسائل حتى لو تعطل العامل أو أُعيد تشغيله، وتوفير طابور رسائل ميتة (**Dead Letter Queue - DLQ**) للرسائل التالفة.

---

## 2. معمارية النظام ومكونات Docker (System Architecture)

تم بناء جميع الخدمات ذاتياً بنسبة 100% باستخدام **Docker Compose**:

```mermaid
flowchart TD
    subgraph ClientLayer ["Client Browser Layer"]
        AdminUI["Admin Dashboard & Orders (/showdash, /mainorders)"]
        SellerUI["Seller Orders (/showorders)"]
        CustomerUI["Customer Order Tracking (/orders)"]
    end

    subgraph AppLayer ["Application & WebSocket Layer"]
        WebServer["Nginx Web Server (:8080)"]
        LaravelApp["Laravel 10 App (:9000)"]
        SoketiWS["Soketi WebSockets Server (:6001)"]
    end

    subgraph AsyncLayer ["Asynchronous Queue & Mail Layer"]
        RabbitMQ["RabbitMQ Broker (:5672, UI :15672)"]
        QueueWorker["Order Queue Worker (CLI Consumer)"]
        Mailpit["Mailpit SMTP & Mail UI (:1025, :8025)"]
    end

    subgraph DataLayer ["Data Stores"]
        MySQLMain["MySQL Main DB (:3307)"]
        RedisCache["Redis (:6379)"]
    end

    CustomerUI -->|POST /storeorder| WebServer
    WebServer --> LaravelApp
    LaravelApp -->|Publish Email Job| RabbitMQ
    LaravelApp -->|Broadcast Event| SoketiWS
    SoketiWS -.->|WebSocket Push| AdminUI
    SoketiWS -.->|WebSocket Push| SellerUI
    SoketiWS -.->|WebSocket Push| CustomerUI

    RabbitMQ -->|Consume Message| QueueWorker
    QueueWorker -->|Send SMTP Email| Mailpit
```

### الخدمات المضمنة في Docker (`docker-compose.yml`):
* **`beershop_rabbitmq`**: صورة `rabbitmq:3-management-alpine` (المنفذ `5672` للاتصال و `15672` للوحة التحكم).
* **`beershop_soketi`**: صورة `quay.io/soketi/soketi:1.6-16-alpine` (المنفذ `6001:6001`) متوافق كلياً مع بروتوكول Pusher v7/v8.
* **`beershop_mailpit`**: صورة `axllent/mailpit:latest` (المنفذ `1025` لاستقبال بريد SMTP و `8025` لاستعراض الإيميلات عبر المتصفح).
* **`beershop_order_queue_worker`**: حاوية مستقلة تعمل في الخلفية بأمر:
  ```bash
  php artisan queue:work rabbitmq --queue=order_emails --tries=3 --timeout=60
  ```
* **`beershop_app` & `beershop_webserver`**: تطبيق Laravel عبر PHP-FPM 8.2 وخادم Nginx على المنفذ `8080`.

---

### 2.1 أين تجد ملف الإعدادات والملفات المتعلقة بكل جزء من أجزاء المتطلب الرابع؟

تم تقسيم المتطلب الرابع هندسياً إلى مكونات متكاملة تغطي المعالجة غير المتزامنة، وضمان عدم ضياع الرسائل، والبث اللحظي عبر الـ WebSockets. إليك خريطة الملفات الكاملة والشرح التفصيلي لكل جزء:

#### 1. شجرة الملفات والمجلدات الشاملة (Full Directory Structure):
```
beershop/
├── config/
│   ├── queue.php            <-- إعدادات اتصال طابور RabbitMQ، وخاصية Durability، والـ DLQ، وفئة Publisher Confirms
│   ├── broadcasting.php     <-- إعدادات اتصال WebSockets مع خادم Soketi المحلي
│   ├── mail.php             <-- إعدادات خوادم البريد (Gmail SMTP الحقيقي + Mailpit المحلي)
│   ├── cache.php            <-- إعدادات الـ Cache والقفل الذري لمنع التكرار (Atomic Concurrency Locks)
│   └── app.php              <-- تسجيل مزودات الخدمة (BroadcastServiceProvider)
├── app/
│   ├── Jobs/
│   │   └── SendOrderConfirmationEmailJob.php  <-- كلاس معالجة وإرسال البريد في الخلفية، وفحص Deduplication، والـ DLQ
│   ├── Mail/
│   │   └── OrderConfirmationMail.php          <-- كلاس توليد وتنسيق رسالة البريد الإلكتروني
│   ├── Models/
│   │   ├── Order.php                          <-- نموذج الطلب متضمناً حقل confirmation_email_sent_at
│   │   └── OutboxMessage.php                  <-- نموذج جدول صندوق الصادر لحفظ الأحداث عند انهيار الوسيط
│   ├── Services/
│   │   └── Queue/
│   │       └── RabbitMQConfirmedQueue.php     <-- كلاس الطابور المخصص لتفعيل تأكيد النشر المتزامن (Publisher Confirms)
│   ├── Modules/Orders/
│   │   ├── Services/
│   │   │   └── OrderService.php               <-- خدمة إنشاء الطلب وحفظ سجل Outbox وإطلاق مهام الطابور والبث
│   │   └── Events/
│   │       ├── OrderCreatedRealtimeEvent.php      <-- حدث إشعار لوحة المسؤول والتاجر لحظياً بطلب جديد
│   │       └── OrderStatusUpdatedRealtimeEvent.php<-- حدث إشعار الزبون والتاجر والمسؤول بتغير حالة الطلب
│   └── Console/Commands/
│       └── RelayOutboxMessagesCommand.php     <-- أمر كونسول ترحيل رسائل الصندوق الصادر المعلقة (php artisan outbox:relay)
├── database/migrations/
│   ├── 2026_11_18_220000_create_outbox_messages_table.php                  <-- هجرة جدول رسائل الصندوق الصادر
│   └── 2026_11_18_220100_add_confirmation_email_sent_at_to_orders_table.php<-- هجرة عمود منع تكرار الإرسال
├── routes/
│   ├── channels.php         <-- التحقق الأمني من صلاحية وهوية المشترك في قنوات البث المشفرة (Admin, Seller, Order)
│   └── web.php              <-- مسارات تأكيد الطلبات وعرض الشاشات
├── resources/
│   ├── js/
│   │   ├── bootstrap.js                 <-- إعداد عميل Laravel Echo مع خادم Soketi WebSockets
│   │   ├── admin_orders_realtime.js     <-- كود الاستماع والتحديث اللحظي لعدادات لوحة المسؤول (/showdash)
│   │   ├── admin_mainorders_realtime.js <-- كود الاستماع وتحديث جدول طلبات المسؤول والأزرار (/mainorders)
│   │   ├── seller_orders_realtime.js    <-- كود الاستماع وتحديث جدول التاجر وإعادة الترتيب (/showorders)
│   │   └── customer_order_realtime.js   <-- كود الاستماع وتحديث بطاقة طلب الزبون وشارات الحالة (/orders)
│   └── views/
│       ├── dashboard/showdash.blade.php         <-- واجهة لوحة تحكم الإدارة
│       ├── orders/mainorders.blade.php          <-- واجهة جدول الطلبات الرئيسي للإدارة
│       ├── orders/showorders.blade.php          <-- واجهة طلبات التاجر
│       ├── orders/orders.blade.php              <-- واجهة تتبع طلبات الزبون
│       └── emails/order_confirmation.blade.php  <-- قالب HTML المنسق لرسالة بريد تأكيد الطلب
├── docker-compose.yml       <-- تعريف الحاويات (rabbitmq, soketi, mailpit, order_queue_worker, app, webserver)
└── tests/Proof/             <-- أدلة الإثبات والاختبارات التلقائية الشاملة
    ├── test_publisher_confirms.php              <-- إثبات تفعيل Publisher Confirms واستلام ACK المتزامن
    ├── test_outbox_confirms_deduplication.php   <-- إثبات منع التكرار (Deduplication) وترحيل الـ Outbox
    ├── test_rabbitmq_outage_simulation.py       <-- محاكاة انهيار وسيط RabbitMQ بالكامل وترحيل الرسائل بعد عودته
    ├── test_simultaneous_mail_delivery.php      <-- إثبات الإرسال المتزامن إلى Gmail SMTP و Mailpit معاً
    ├── test_queue_durability_proof.py           <-- إثبات بقاء الرسائل في RabbitMQ عند إيقاف العامل
    ├── test_dlq_proof.py                        <-- إثبات عزل الرسائل التالفة في طابور order_emails_dlq
    ├── test_live_websocket_delivery.py          <-- إثبات اتصال واستلام أحداث WebSockets الحية
    ├── test_admin_receives_status_updates.py    <-- إثبات تحديث واجهة المسؤول لحظياً
    ├── test_seller_receives_status_updates.py   <-- إثبات تحديث واجهة التاجر لحظياً
    └── test_mainorders_realtime_seller_confirm.py<-- إثبات ظهور زر driver-confirm وتحديث /mainorders فورياً
```

---

#### 2. الشرح التفصيلي المصنف حسب أجزاء وميزات المتطلب:

* **أ) إعدادات خادم RabbitMQ وتأكيد النشر (Publisher Confirms):**
  * **ملف الإعدادات:** `config/queue.php` و `.env` (متغيرات `RABBITMQ_HOST`, `RABBITMQ_PORT`, `RABBITMQ_USER`, `RABBITMQ_PASSWORD`).
  * **فئة الطابور المخصصة:** `app/Services/Queue/RabbitMQConfirmedQueue.php` (تضع القناة في نمط `confirm_select()` وتنتظر تأكيد الوسيط `wait_for_pending_acks`).
  * **واجهة الفحص:** لوحة RabbitMQ Management عبر `http://localhost:15672` (المستخدم: `beershop_rabbit` / كلمة المرور: `rabbit_password`).
  * **ملف الاختبار:** `tests/Proof/test_publisher_confirms.php` و `tests/Proof/test_queue_durability_proof.py`.

* **ب) عامل الطابور والإرسال المتزامن للبريد (Dual Delivery: Gmail SMTP + Mailpit):**
  * **ملف الإعدادات:** `config/mail.php` و `.env` و `docker-compose.yml` (حاوية `order_queue_worker`).
  * **وظيفة البريد:** `app/Jobs/SendOrderConfirmationEmailJob.php` (تنفذ الإرسال لـ Gmail الحقيقي ولـ Mailpit المحلي معاً).
  * **قالب البريد:** `app/Mail/OrderConfirmationMail.php` و `resources/views/emails/order_confirmation.blade.php`.
  * **واجهة الفحص:** واجهة Mailpit عبر `http://localhost:8025` وصندوق وارد Gmail الحقيقي.
  * **ملف الاختبار:** `tests/Proof/test_simultaneous_mail_delivery.php`.

* **ج) طابور الرسائل الميتة (Dead Letter Queue - DLQ):**
  * **ملف الإعدادات:** `config/queue.php` (ضمن مصفوفة `arguments` التي تربط الطابور بـ `order_emails_dlx` و `order_emails_dlq`).
  * **منطق المعالجة عند الفشل:** دالة `failed(?Throwable $exception)` في `app/Jobs/SendOrderConfirmationEmailJob.php`.
  * **واجهة الفحص:** ظهور طابور `order_emails_dlq` في لوحة RabbitMQ واستقراره عند حدوث خطأ دائم.
  * **ملف الاختبار:** `tests/Proof/test_dlq_proof.py`.

* **د) منع تكرار إرسال الرسائل والقفل الذري (Idempotent Consumer & Deduplication):**
  * **ملف الهجرة:** `database/migrations/2026_11_18_220100_add_confirmation_email_sent_at_to_orders_table.php`.
  * **النموذج:** `app/Models/Order.php` (حقل `confirmation_email_sent_at`).
  * **منطق المنع والقفل:** في دالة `handle()` داخل `app/Jobs/SendOrderConfirmationEmailJob.php` عبر فحص الحقل واستخدام `Cache::lock`.
  * **ملف الاختبار:** `tests/Proof/test_outbox_confirms_deduplication.php`.

* **هـ) نمط صندوق الصادر لضمان عدم ضياع الرسائل (Transactional Outbox Pattern):**
  * **ملف الهجرة:** `database/migrations/2026_11_18_220000_create_outbox_messages_table.php`.
  * **النموذج:** `app/Models/OutboxMessage.php`.
  * **منطق الحفظ في الخدمة:** `app/Modules/Orders/Services/OrderService.php` (حفظ الحدث بحالة `pending` قبل النشر).
  * **أمر الترحيل:** `app/Console/Commands/RelayOutboxMessagesCommand.php` (`php artisan outbox:relay`).
  * **ملف الاختبار:** `tests/Proof/test_rabbitmq_outage_simulation.py`.

* **و) خادم WebSockets والتصديق الأمني (Soketi Real-Time Broadcasting):**
  * **ملف الإعدادات:** `config/broadcasting.php` و `.env` و `docker-compose.yml` (حاوية `soketi`).
  * **أحداث البث:** `app/Modules/Orders/Events/OrderCreatedRealtimeEvent.php` و `OrderStatusUpdatedRealtimeEvent.php`.
  * **التحقق والصلاحيات:** `routes/channels.php`.
  * **ملف الاختبار:** `tests/Feature/BroadcastingAuthSecurityTest.php` و `tests/Proof/test_live_websocket_delivery.py`.

* **ز) واجهات المستخدم والتحديث اللحظي (Echo / Blade Frontend):**
  * **ملف الربط للعميل:** `resources/js/bootstrap.js` (إعداد `window.Echo` مع منفذ Soketi `6001`).
  * **ملفات جافاسكربت الواجهات:** مجلد `resources/js/` (`admin_orders_realtime.js`, `admin_mainorders_realtime.js`, `seller_orders_realtime.js`, `customer_order_realtime.js`).
  * **ملفات القوالب:** مجلد `resources/views/` (`dashboard/showdash.blade.php`, `orders/mainorders.blade.php`, `orders/showorders.blade.php`, `orders/orders.blade.php`).
  * **ملف الاختبار:** `tests/Proof/test_admin_receives_status_updates.py` و `test_seller_receives_status_updates.py` و `test_mainorders_realtime_seller_confirm.py`.

---

#### 3. جدول الملخص المرجعي السريع:

| الجزء / الميزة | ملف الإعدادات (Configuration) | الملفات البرمجية المسؤولة (Source Code) | واجهة الفحص / أمر التشغيل | ملفات الاختبار والإثبات (Test Proofs) |
| :--- | :--- | :--- | :--- | :--- |
| **1. طابور RabbitMQ وتأكيد النشر (Publisher Confirms)** | `config/queue.php`<br>`.env`<br>`docker-compose.yml` | `app/Services/Queue/RabbitMQConfirmedQueue.php`<br>`app/Modules/Orders/Services/OrderService.php` | لوحة RabbitMQ:<br>`http://localhost:15672` | `tests/Proof/test_publisher_confirms.php`<br>`tests/Proof/test_queue_durability_proof.py` |
| **2. عامل الطابور والإرسال المزدوج (Gmail SMTP + Mailpit)** | `config/mail.php`<br>`.env`<br>`docker-compose.yml` | `app/Jobs/SendOrderConfirmationEmailJob.php`<br>`app/Mail/OrderConfirmationMail.php`<br>`resources/views/emails/order_confirmation.blade.php` | واجهة Mailpit:<br>`http://localhost:8025`<br>وصندوق Gmail | `tests/Proof/test_simultaneous_mail_delivery.php` |
| **3. طابور الرسائل الميتة (Dead Letter Queue - DLQ)** | `config/queue.php`<br>(إعدادات DLX/DLQ) | دالة `failed()` في:<br>`app/Jobs/SendOrderConfirmationEmailJob.php` | طابور `order_emails_dlq` في لوحة RabbitMQ | `tests/Proof/test_dlq_proof.py` |
| **4. منع تكرار الإرسال والقفل الذري (Deduplication & Lock)** | `config/cache.php` | `app/Jobs/SendOrderConfirmationEmailJob.php`<br>`app/Models/Order.php`<br>`database/migrations/2026_11_18_220100_add_confirmation_email_sent_at_to_orders_table.php` | فحص حقل:<br>`orders.confirmation_email_sent_at` | `tests/Proof/test_outbox_confirms_deduplication.php` |
| **5. نمط صندوق الصادر الموزع (Transactional Outbox)** | `config/queue.php` | `app/Models/OutboxMessage.php`<br>`app/Modules/Orders/Services/OrderService.php`<br>`app/Console/Commands/RelayOutboxMessagesCommand.php`<br>`database/migrations/2026_11_18_220000_create_outbox_messages_table.php` | أمر الترحيل:<br>`php artisan outbox:relay` | `tests/Proof/test_rabbitmq_outage_simulation.py` |
| **6. خادم الـ WebSockets والتصديق الأمني (Soketi Server)** | `config/broadcasting.php`<br>`.env`<br>`docker-compose.yml` | `routes/channels.php`<br>`app/Modules/Orders/Events/OrderCreatedRealtimeEvent.php`<br>`app/Modules/Orders/Events/OrderStatusUpdatedRealtimeEvent.php` | منفذ السيرفر:<br>`ws://localhost:6001` | `tests/Feature/BroadcastingAuthSecurityTest.php`<br>`tests/Proof/test_live_websocket_delivery.py` |
| **7. شاشات المستخدم والتحديث اللحظي (Echo / Frontend UI)** | `resources/js/bootstrap.js`<br>`vite.config.js` | لوحة الإدارة: `resources/views/dashboard/showdash.blade.php`<br>طلبات الإدارة: `resources/views/orders/mainorders.blade.php`<br>طلبات التاجر: `resources/views/orders/showorders.blade.php`<br>تتبع الزبون: `resources/views/orders/orders.blade.php` | واجهة المتصفح:<br>`http://localhost:8080` | `tests/Proof/test_admin_receives_status_updates.py`<br>`tests/Proof/test_seller_receives_status_updates.py`<br>`tests/Proof/test_mainorders_realtime_seller_confirm.py` |

---

## 3. تفاصيل التنفيذ البرمجي (Implementation Details)

### 3.1 معالجة الطوابير غير المتزامنة (RabbitMQ & Jobs)
* **تثبيت حزمة الربط**: تم تثبيت وتفعيل حزمة `vyuldashev/laravel-queue-rabbitmq` للتكامل المباشر مع طوابير RabbitMQ.
* **إعداد الطابور في `config/queue.php`**:
  * الطابور الرئيسي: `order_emails` مع خاصية `durable => true` لضمان كتابة الرسائل على القرص.
  * إعداد الـ DLQ: توجيه الرسائل الفاشلة نهائياً (`x-dead-letter-exchange` و `x-dead-letter-routing-key`) إلى طابور `order_emails_dlq`.
* **وظيفة إرسال البريد (`App\Jobs\SendOrderConfirmationEmailJob`)**:
  * تنفّذ الواجهة `ShouldQueue` وتتصل بقناة `rabbitmq`.
  * يتم استدعاؤها فور حفظ الطلب في `OrderService::create` دون انتظار إرسال البريد الخارجي.
  * **الإرسال المزدوج المتزامن (Dual Simultaneous Delivery):** ترسل إيميل التأكيد بشكل متزامن إلى:
    1. **خدمة البريد الحقيقية الخارجية (Gmail SMTP):** عبر `smtp.gmail.com:587` باستخدام تشفير TLS وحساب Google App Password لتصل الرسالة فعلياً لصندوق بريد الزبون الخارجي.
    2. **خدمة Mailpit المحلية في Docker:** عبر `mailpit:1025` لمعاينة وفحص الإيميلات فورياً عبر المتصفح على الرابط `http://localhost:8025` دون الحاجة لفتح بريد شخصي.
* **قالب البريد الإلكتروني (`App\Mail\OrderConfirmationMail`)**:
  * يرسل رسالة HTML منسقة تحتوي على تفاصيل المنتجات والأسعار إلى بريد الزبون.

### 3.1.1 تأكيد النشر في RabbitMQ (Publisher Confirms Mode)
* **المشكلة الهندسية:** في الوضع الافتراضي لـ AMQP، يقوم الناشر (Laravel) بإلقاء الرسالة على السيرفر ولا ينتظر تأكيد استلامها، فإذا انقطع الاتصال أو امتلأت الذاكرة قد تضيع الرسالة دون أن يعلم الناشر.
* **الحل المنفذ (`App\Services\Queue\RabbitMQConfirmedQueue`):**
  * تم إنشاء فئة طابور مخصصة تفعل وضع `confirm_select()` على قناة AMQP.
  * عند نشر الرسالة، تنتظر القناة تأكيداً متزامناً (`basic.ack`) من وسيط RabbitMQ يثبت كتابة الرسالة وحفظها في الطابور الدائم (Durable Queue) قبل متابعة التنفيذ.
  * في حال رفض السيرفر للرسالة (`basic.nack`) أو حدوث مهلة زمنية، يتم إطلاق استثناء فوراً ليتم حفظ الرسالة في جدول الـ Outbox.

### 3.1.2 منع تكرار الرسائل ومعالجة التزامن (Idempotent Consumer & Deduplication)
* **المشكلة الهندسية:** عند إعادة تشغيل الخدمات أو حدوث انقطاع شبكة أثناء إرسال الـ ACK، قد يُعاد إرسال الرسالة من الطابور (At-Least-Once Delivery)، مما يؤدي لإرسال إيميلات مكررة ومزعجة للزبون.
* **الحل المنفذ في `SendOrderConfirmationEmailJob`:**
  1. **التحقق من حالة الطلب (Idempotency Check):** فحص حقل `confirmation_email_sent_at` في جدول `orders`؛ إذا كان الحقل مسجلاً مسبقاً، يتم تجاوز الإرسال فوراً وتسجيل:
     `[Deduplication] Confirmation email already sent for Order #X. Skipping redundant send.`
  2. **القفل الذري (Atomic Lock):** استخدام `Cache::lock("order_email_lock_{$order->id}", 30)` لمنع أي تضارب بين أكثر من Worker في حال سحب نفس الوظيفة في نفس اللحظة.
  3. **تسجيل طابع الإرسال:** فور نجاح الإرسال يتم حفظ الطابع الزمني `confirmation_email_sent_at = now()`.

### 3.1.3 نمط صندوق الصادر الموزع (Transactional Outbox Pattern)
* **المشكلة الهندسية:** في حال انهيار أو توقف خادم RabbitMQ بالكامل لحظة إتمام الزبون لطلبه، سيفشل الاتصال بالوسيط وتضيع الرسالة الجديدة.
* **الحل المنفذ:**
  1. **جدول `outbox_messages`:** عند إتمام الطلب في `OrderService`، يتم إنشاء سجل للحدث بحالة `pending` داخل قاعدة بيانات MySQL.
  2. **المحاولة الفورية:** يحاول النظام نشر الحدث فوراً في RabbitMQ؛ إن نجح يُعلّم السجل كـ `published`. وإن فشل لانقطاع الوسيط، يتم التقاط الخطأ مع بقاء السجل كـ `pending` دون أن ينهار طلب الزبون.
  3. **مُرحّل الصندوق الصادر (`php artisan outbox:relay`):** أمر كونسول يقوم بفحص كافة الرسائل المعلقة وإعادة نشرها في RabbitMQ مع ميزة Publisher Confirms فور عودة الوسيط للعمل.

### 3.2 أحداث البث المباشر (Real-Time Events & WebSockets)
تم إنشاء حدثين رئيسيين ينفذان الواجهة `ShouldBroadcastNow`:
1. **`OrderCreatedRealtimeEvent`**:
   * **القنوات المنشورة**:
     * `private-admin.orders`: إعلام لوحة الإدارة فوراً بإضافة الطلب وتحديث العدادات.
     * `private-seller.orders.{sellerId}`: إعلام التاجر المعني بالمنتجات بوجود طلب جديد.
   * **البيانات المبثوثة**: تتضمن تفاصيل الطلب، اسم الزبون، الإجمالي، وتفاصيل أجزاء الطلب (`order_parts`).
2. **`OrderStatusUpdatedRealtimeEvent`**:
   * **القنوات المنشورة**:
     * `private-order.{orderId}`: خاصة بالزبون صاحب الطلب فقط.
     * `private-admin.orders`: خاصة بالمسؤولين فقط.
     * `private-seller.orders.{sellerId}`: خاصة بالتجار أصحاب الأجزاء المشمولة بالطلب.
   * **البيانات المبثوثة**:
     * `order_id`: رقم الطلب.
     * `order_part_ids`: أرقام أجزاء الطلب التابعة للتاجر.
     * `order_parts`: تفاصيل حالة كل جزء.
     * `status`: كود الحالة الجديد (`0`, `1`, `2`, `3`).
     * `status_label`: التسمية التوضيحية للحالة (`With Seller`, `With Delivery Corp`, `With Customer`, `Order Finished`).

### 3.3 الأمان والتحقق من الصلاحيات (`routes/channels.php`)
تطبيق قيود صارمة على قنوات البث لمنع أي تنصت غير مصرح به:
* **قناة الإدارة `private-admin.orders`**:
  ```php
  Broadcast::channel('admin.orders', function ($user) {
      return $user && $user->role === 'admin';
  });
  ```
* **قناة التاجر `private-seller.orders.{sellerId}`**:
  ```php
  Broadcast::channel('seller.orders.{sellerId}', function ($user, $sellerId) {
      return $user && ((int) $user->id === (int) $sellerId || $user->role === 'admin');
  });
  ```
* **قناة الزبون `private-order.{orderId}`**:
  ```php
  Broadcast::channel('order.{orderId}', function ($user, $orderId) {
      $order = Order::find($orderId);
      return $order && ((int) $user->id === (int) $order->user_id || $user->role === 'admin');
  });
  ```

### 3.4 واجهات المستخدم التفاعلية (Blade & Dynamic DOM Manipulation)
* **بناء الأصول (Vite & Laravel Echo)**:
  * تم ضبط `resources/js/bootstrap.js` لربط `Laravel Echo` بمكتبة `pusher-js` وتوجيه الاتصال إلى `wsHost: window.location.hostname` والمنفذ `6001` مع تفعيل `forceTLS: false`.
* **لوحة تحكم المسؤول (`resources/views/admin/dashboard.blade.php`)**:
  * الاستماع لحدث `order.created`: إدراج صف الطلب الجديد بأعلى جدول "Last Orders" وزيادة عداد `Uncompleted Orders` بـ 1 مع وميض بصري لطيف دون تحديث الصفحة.
  * الاستماع لحدث `order.status.updated`: تحديث شريط التقدم (Progress Bar) ونسبة الإنجاز فوراً، وتحديث عدادات الطلبات المنتهية وغير المنتهية عند إتمام الطلب.
* **صفحة كافة الطلبات لدى المسؤول (`resources/views/admin/orders.blade.php` - `/mainorders`)**:
  * تحديث العمود الثامن (`status`) فوراً بلون مميز.
  * تحديث العمود التاسع (`Actions`) لإنشاء زر الإجراء التالي فورياً (مثل زر `driver-confirm`).
  * تحديث العمود العاشر (`order parts`) ليتحول تلقائياً من `S:with seller` إلى `S:with driver` أو `S:orderfinished`.
* **صفحة طلبات التاجر (`resources/views/seller/orders.blade.php` - `/showorders`)**:
  * ترتيب الطلبات تصاعدياً حسب الأحدث أولاً (`latest('id')`).
  * ربط الصفوف بمعرفات دقيقة `data-order-id` و `data-orderpart-id`.
  * إدراج أي طلب جديد فور إنشائه بالأعلى مباشرة.
  * عند موافقة التاجر أو السائق أو استلام الزبون، تتغير الحالة فوراً إلى `with diliverd corporation` أو `in user receive confirmed` أو `finishedorder` مع وميض بصري يوضح الاستجابة اللحظية.
* **صفحة متابعة الزبون (`resources/views/orders.blade.php` - `/showuserorders` أو `/orders`)**:
  * استماع حصري لقناة الطلب الخاص بالزبون `private-order.{id}`.
  * انتقال شارة الحالة فوراً من `With Seller` إلى `With Delivery Corp` ثم `With Customer`.
  * إظهار زر "تأكيد الاستلام" (Confirm Receipt) فوراً وبشكل ديناميكي عند وصول الطلب إلى مرحلة التوصيل دون الحاجة لإعادة تحميل الصفحة.

### 3.5 معالجة مشكلة الذاكرة في قواعد البيانات الكبيرة (Memory Optimization)
أثناء الاختبار تحت أحمال بيانات ضخمة (أكثر من 200,000 طلب)، كانت استعلامات لوحة التحكم تستنزف ذاكرة PHP (`Allowed memory size exhausted`). تم حل ذلك عبر:
* ترقيم الصفحات (`Pagination`) لكل الجداول بمعدل 10 طلبات لكل صفحة.
* حصر جلب `OrderPart` و `OrderDetail` فقط للصفحات المعروضة عبر `whereIn('order_id', $orderIds)`.
* إنشاء أمر تفريغ وإعادة تعيين آمن وسريع:
  ```bash
  php artisan orders:reset-to-50
  ```
  يقوم بمسح البيانات الاختبارية وزرع 50 طلباً واقعياً لاختبار كامل السيناريوهات بسرعة وسلاسة.

---

## 4. كيفية التشغيل من الصفر (How to Run From Scratch)

لأي مستخدم أو مصحح يستنسخ المشروع من GitHub، تم تجهيز البيئة لتكون ذاتية الإعداد بالكامل عبر الخطوات التالية:

### الخطوة 1: تهيئة ملف البيئة (`.env`)
انسخ ملف الإعدادات النموذجي `.env.example` إلى `.env`:
```bash
cp .env.example .env
```
تأكد من أن ملف `.env` يتضمن إعدادات RabbitMQ و Soketi و Mailpit التالية:
```env
QUEUE_CONNECTION=rabbitmq

RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=beershop_rabbit
RABBITMQ_PASSWORD=rabbit_password
RABBITMQ_VHOST=/
RABBITMQ_QUEUE=order_emails

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="orders@beershop.local"
MAIL_FROM_NAME="${APP_NAME}"

BROADCAST_DRIVER=pusher
PUSHER_APP_ID=beershop_app_id
PUSHER_APP_KEY=beershop_app_key
PUSHER_APP_SECRET=beershop_app_secret
PUSHER_APP_CLUSTER=mt1
PUSHER_HOST=soketi
PUSHER_PORT=6001
PUSHER_SCHEME=http

VITE_APP_NAME="${APP_NAME}"
VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
VITE_PUSHER_HOST="localhost"
VITE_PUSHER_PORT="${PUSHER_PORT}"
VITE_PUSHER_SCHEME="${PUSHER_SCHEME}"
```

### الخطوة 2: تشغيل الحاويات (Docker Containers)
من موجه الأوامر في مجلد المشروع:
```bash
docker compose up -d
```
تحقق من أن جميع الخدمات والحاويات تعمل وحالتها سليمة (`Up / healthy`):
```bash
docker compose ps
```

### الخطوة 3: تثبيت الحزم (Composer & NPM)
إذا تم استنساخ المشروع حديثاً من GitHub:
```bash
# تثبيت حزم PHP داخل الحاوية
docker compose exec -T app composer install

# تثبيت حزم Node وبناء الواجهة الأمامية
npm install
npm run build
```

### الخطوة 4: توليد مفتاح التطبيق (App Key)
```bash
docker compose exec -T app php artisan key:generate
```

### الخطوة 5: تهيئة البيانات الاختبارية النظيفة (Reset to 50 Real Orders)
لتجهيز قاعدة البيانات بحالات طلبات متوازنة وخالية من مشاكل الذاكرة:
```bash
docker compose exec -T app php artisan orders:reset-to-50
```

---

## 4.1 كيفية الدخول واستخدام لوحات التحكم المساندة (Accessing RabbitMQ & Mailpit UIs)

### أولاً: لوحة إدارة وسيط الرسائل (RabbitMQ Management Dashboard)

توفر لوحة RabbitMQ رؤية مباشرة ولحظية لحركة الرسائل، الطوابير، ومعدلات الاستهلاك:

* **رابط الوصول (URL):** [http://localhost:15672](http://localhost:15672)
* **اسم المستخدم (Username):** `beershop_rabbit` (أو `guest`)
* **كلمة المرور (Password):** `rabbit_password` (أو `guest`)

#### كيفية مراقبة الطوابير وفهم الأرقام في الواجهة:
1. بعد تسجيل الدخول، اضغط على تبويب **Queues** من الشريط العلوي.
2. ستجد طابورين رئيسيين تم إنشاؤهما وضبطهما:
   * **`order_emails`**: الطابور الرئيسي (Classic Durable `D`). يحمل خاصية البقاء على القرص حتى عند إعادة تشغيل الحاوية.
   * **`order_emails_dlq`**: طابور الرسائل الميتة (Dead Letter Queue)، المخصص لاحتجاز الرسائل التالفة بعد استنفاد محاولات المعالجة (`max_tries = 3`).
3. **لماذا تظهر الأرقام `Ready: 0` تحت التشغيل الطبيعي؟**
   * لأن حاوية العامل المستقل `beershop_order_queue_worker` تعمل باستمرار في الخلفية وتستمع للطابور.
   * عند إنشاء أي طلب، يُنشر البريد في الطابور، فيقوم العامل بسحبه ومعالجته وإرسال الـ `ack` في أجزاء من الثانية (**أقل من 30ms**)، فيُحذف فوراً من الطابور قبل تحديث شاشة المتصفح.
   * لمشاهدة الحركة، راقب أعمدة **Message rates**: عمود `incoming` وعمود `deliver / get` وعمود `ack`، أو اضغط على اسم الطابور `order_emails` لمشاهدة الرسم البياني الحي لتدفق الرسائل.
4. **كيف ترى تراكم الرسائل في الطابور (`Ready: 2`)؟**
   * عند إيقاف العامل (`docker compose stop order_queue_worker`) وإنشاء طلبات، ستتراكم الرسائل في الطابور وترى `Ready: 2`. وفور إعادة تشغيل العامل (`docker compose start order_queue_worker`) يسحبها العامل ويعود العداد إلى `0` دون ضياع أي رسالة (كما في اختبار `test_queue_durability_proof.py`).
5. **كيف ترى رسائل الـ DLQ (`Ready: 1`)؟**
   * عند فشل رسالة نهائياً بعد استنفاد المحاولات (كما في اختبار `test_dlq_proof.py`)، ستنتقل تلقائياً إلى `order_emails_dlq` لتبقى محتجزة للفحص الإداري.

---

### ثانياً: لوحة استعراض البريد الإلكتروني (Mailpit Web UI)

توفر خدمة **Mailpit** خادم SMTP محلي مفتوح المصدر يلتقط كل الرسائل الصادرة دون إرسالها للإنترنت الحقيقي، مع واجهة ويب تفاعلية لمعاينتها:

* **رابط الواجهة (Web UI):** [http://localhost:8025](http://localhost:8025)
* **منفذ استقبال البريد (SMTP Port):** `1025`
* **بيانات الدخول:** لا تتطلب اسم مستخدم أو كلمة مرور (تفتح الواجهة مباشرة).

#### كيفية معاينة رسائل التأكيد:
1. عند إنشاء أي طلب جديد، ستظهر رسالة البريد فوراً في صندوق الوارد بـ Mailpit بعنوان: `New Order #... Confirmation`.
2. اضغط على الرسالة لاستعراض:
   * **عرض الـ HTML:** التصميم المنسق للبريد مع تفاصيل العميل والعنوان والمنتجات والإجمالي.
   * **البيانات الوصفية (Headers):** وقت الإرسال، المرسل (`orders@beershop.local`)، والمستلم (`user@...`).
   * **النسخة النصية (Raw Text):** كود المصدر للمحتوى.

---

### ثالثاً: فحص جاهزية خادم الـ WebSockets (Soketi Health Check)

* **منفذ الخدمة (Port):** `6001`
* **رابط فحص الجاهزية (Health Check):** [http://localhost:6001/ready](http://localhost:6001/ready)
* **الاستجابة السليمة:** يُرجع كود `HTTP 200 OK` وجسم استجابة `OK`، مما يؤكد جاهزية خادم الـ WebSockets لاستقبال اتصالات المتصفحات.

---

---

## 5. دليل الاختبار اليدوي عبر المتصفح (Manual UI Testing Guide)

لاختبار دورة الحياة الكاملة للطلب وتأكيد التحديثات اللحظية، افتح **3 نوافذ متصفح مستقلة** (أو نوافذ تصفح متخفٍ Incognito):

| الدور (Role) | البريد الإلكتروني | كلمة المرور | رابط الصفحة المفتوحة |
| :--- | :--- | :--- | :--- |
| **المسؤول (Admin)** | `aa@gmail.com` | `0000` | `http://localhost:8080/showdash` و `http://localhost:8080/mainorders` |
| **التاجر (Seller)** | `bb@gmail.com` | `0000` | `http://localhost:8080/showorders` |
| **الزبون (Customer)** | `cc@gmail.com` | `0000` | `http://localhost:8080/orders` (أو `/showuserorders`) |

### سيناريو دورة الطلب اللحظية (End-to-End Test):

#### 1. إنشاء الطلب (Customer Creates Order)
* في نافذة **الزبون**، أضف أي منتج إلى السلة، وانتقل إلى `/checkout` واضغط **Place Order** (أو نفّذ الأمر التالي لإنشاء طلب اختبار فوري):
  ```bash
  docker compose exec -T app php artisan order:create-test-pending
  ```
* **المشاهدة والملاحظة:**
  * **نافذة المسؤول (`/showdash`):** يظهر الطلب فوراً في أعلى جدول `Last Orders` دون تحديث، ويزداد عداد `Uncompleted Orders` بمقدار 1.
  * **نافذة المسؤول (`/mainorders`):** يضاف صف الطلب فوراً بالأعلى وحالته `with seller`.
  * **نافذة التاجر (`/showorders`):** يظهر الطلب فوراً في أعلى الصفحة بحالة `in seller confirmed` مع زر الإجراء `confirm-order`.
  * **خادم البريد Mailpit (`http://localhost:8025`):** وصل إيميل تأكيد الطلب فوراً في الخلفية عبر RabbitMQ.

#### 2. موافقة التاجر (Seller Confirms Order)
* في نافذة **التاجر** (`/showorders`)، اضغط على زر **`confirm-order`** أمام الطلب الجديد.
* **المشاهدة والملاحظة:**
  * **نافذة التاجر:** تتحول الحالة مباشرة إلى `with diliverd corporation` ويختفي زر الموافقة.
  * **نافذة المسؤول (`/mainorders`):** تتحول حالة الطلب تلقائياً إلى `with driver corporation`، ويظهر فوراً زر **`driver-confirm`**، ويتغير عمود أجزاء الطلب إلى `S:with driver` دون أي تحديث للصفحة!
  * **نافذة الزبون (`/orders`):** تتغير الشارة لحظياً من `With Seller` إلى `With Delivery Corp`.

#### 3. إرسال الطلب مع السائق (Admin Confirms Driver Delivery)
* في نافذة **المسؤول** (`/mainorders`)، اضغط على زر **`driver-confirm`**.
* **المشاهدة والملاحظة:**
  * **نافذة الزبون (`/orders`):** تتغير الشارة مباشرة إلى `With Customer` ويظهر فوراً زر أخضر جديد بعنوان **`Confirm Receipt`** (تأكيد الاستلام).
  * **نافذة التاجر (`/showorders`):** تتغير الحالة لحظياً إلى `in user receive confirmed`.

#### 4. إنهاء الطلب واستلام الزبون (Customer Confirms Receipt)
* في نافذة **الزبون** (`/orders`)، اضغط على زر **`Confirm Receipt`** (أو يضغط المسؤول على `costemer-confirm`).
* **المشاهدة والملاحظة:**
  * **نافذة الزبون:** تصبح الشارة خضراء مكتملة `Order Finished`.
  * **نافذة التاجر:** تتحول الحالة إلى `finishedorder` مع وميض أخضر يؤكد الإتمام.
  * **نافذة لوحة المسؤول (`/showdash`):** يزداد عداد **Completed Orders** بمقدار (+1)، وينقص عداد **Uncompleted Orders** بمقدار (-1)، ويصل شريط التقدم إلى `100% order completed` فورياً دون تحديث الصفحة.

---

## 6. دليل الاختبارات الآلية الأكاديمية (Automated Verification Proofs)

تم إعداد حزمة نصوص اختبارية آلية في المجلد `tests/Proof/` لإثبات كل نقطة في وثيقة المتطلب الرابع بشكل قاطع وقابل لإعادة الإنتاج:

### اختبار 1: إثبات عدم ضياع الرسائل وتعطيل العامل (Durability Proof)
**الهدف:** إثبات أن إيقاف العامل ثم إعادة تشغيله لا يضيع أي رسالة بريد.
```bash
python tests/Proof/test_queue_durability_proof.py
```
* **آلية العمل:**
  1. يقوم بإيقاف حاوية العامل: `docker compose stop order_queue_worker`.
  2. ينشر رسالتي بريد لطلبين جديدين في RabbitMQ.
  3. يتحقق من لوحة RabbitMQ أن الرسائل محفوظة كـ `Ready: 2` في الطابور الدائم (Durable).
  4. يعيد تشغيل العامل: `docker compose start order_queue_worker`.
  5. يسحب العامل الرسائل ويعالجها ويعود الطابور إلى `0` دون ضياع أي رسالة.

---

### اختبار 2: إثبات طابور الرسائل الميتة (Dead Letter Queue Proof)
**الهدف:** إثبات انتقال الرسائل الفاشلة نهائياً إلى طابور منفصل يسمى DLQ بعد استنفاد محاولات الإعادة.
```bash
python tests/Proof/test_dlq_proof.py
```
* **آلية العمل:**
  1. يقوم بحقن رسالة تالفة عمداً (Malformed Poison Payload).
  2. يقوم العامل بمحاولة معالجتها واستنفاد عدد المحاولات القصوى (`max_tries = 3`).
  3. يوجه RabbitMQ الرسالة الفاشلة تلقائياً إلى طابور `order_emails_dlq`.
  4. يتحقق الاختبار من أن `order_emails_dlq` استلم الرسالة بنجاح لمنع تعطل باقي الطابور.

---

### اختبار 3: إثبات التوصيل اللحظي لطلب جديد للمسؤول (Live WebSockets Delivery Proof)
**الهدف:** فتح اتصال TCP WebSocket حقيقي مع خادم Soketi، والاشتراك في `private-admin.orders`، والتحقق من استقبال إشعار الطلب لحظياً.
```bash
python tests/Proof/test_live_websocket_delivery.py
```
* **النتيجة المتوقعة:** اتصال ناجح برقم `socket_id`، تصديق أمني عبر `/broadcasting/auth`، واستقبال حدث `order.created` خلال أجزاء من الثانية.

---

### اختبار 4: إثبات التحديث اللحظي للمسؤول عند موافقة التاجر والزبون
**الهدف:** إثبات استلام المسؤول لحدث `order.status.updated` عند موافقة التاجر وكذلك عند إنهاء الزبون للطلب.
```bash
python tests/Proof/test_admin_receives_status_updates.py
```
* **النتيجة المتوقعة:**
  * `[SUCCESS] PROVEN: Admin received instant Seller Confirmation for Order!`
  * `[SUCCESS] PROVEN: Admin received instant Customer Finish Event for Order!`
  * `[SUCCESS] PROVEN: Seller orders are sorted newest first!`

---

### اختبار 5: إثبات التحديث اللحظي لصفحة التاجر (`/showorders`)
**الهدف:** إثبات تحديث واجهة التاجر وتغير النصوص لحظياً لحالتي `With Customer` و `Order Finished`.
```bash
python tests/Proof/test_seller_receives_status_updates.py
```
* **النتيجة المتوقعة:**
  * `[SUCCESS] PROVEN: Seller received 'With Customer' (status 2) update!`
  * `[SUCCESS] PROVEN: Seller received 'Order Finished' (status 3) update!`

---

### اختبار 6: إثبات التحديث اللحظي لصفحة المسؤول (`/mainorders`)
**الهدف:** إثبات تحديث حالة الطلب في جدول `/mainorders`، وظهور زر `driver-confirm`، وتحديث عمود أجزاء الطلب لحظياً فور موافقة التاجر.
```bash
python tests/Proof/test_mainorders_realtime_seller_confirm.py
```
* **النتيجة المتوقعة:**
  * `[SUCCESS] PROVEN: Admin captured seller confirmation for Order!`
  * `[SUCCESS] Status: '1', Label: 'With Delivery Corp'`

---

### اختبار 7: إثبات أمان وتصديق القنوات المشفرة (Security & Channel Authorization)
**الهدف:** فحص أمان القنوات البرمجية عبر PHPUnit لمنع غير المصرح لهم من الاشتراك بقنوات الإدارة والتجار والزبائن.
```bash
docker compose exec -T app php artisan test --filter=BroadcastingAuthSecurityTest
```
* **النتيجة المتوقعة:** نجاح كافة الاختبارات التسعة (`9 passed, 0 failed`) بنسبة 100%.

---

### اختبار 8: إثبات كفاءة الذاكرة وعدم استنزاف الموارد (Memory Exhaustion Proof)
**الهدف:** فحص سرعة استجابة كافة صفحات الطلبات العشرة والتأكد من خلوها تماماً من أي خطأ ذاكرة:
```bash
python tests/Proof/test_all_order_pages_memory.py
```
* **النتيجة المتوقعة:** تحميل جميع الصفحات العشر بنجاح (`HTTP 200`) في أقل من ثانية واحدة لكل صفحة مع استهلاك ذاكرة منخفض جداً.

---

### اختبار 9: إثبات تأكيد النشر ومنع التكرار (Outbox + Confirms + Deduplication)
**الهدف:** فحص تأكيد النشر المتزامن مع وسيط RabbitMQ (Publisher Confirms)، ومنع إرسال أي إيميل مكرر للطلب الواحد (Idempotent Deduplication)، والتأكد من ترحيل رسائل الصندوق الصادر:
```bash
docker compose exec -T app php tests/Proof/test_outbox_confirms_deduplication.php
```
* **النتيجة المتوقعة:**
  * `[SUCCESS] Publisher Confirms enabled! Message ACK confirmed by RabbitMQ broker.`
  * `[SUCCESS] Deduplication confirmed! Redundant email dispatch was safely blocked.`
  * `[SUCCESS] Outbox message transitioned to 'published'`

---

### اختبار 10: محاكاة انهيار وسيط RabbitMQ واستعادة الرسائل (Outbox Outage Recovery)
**الهدف:** إيقاف حاوية RabbitMQ تماماً، إجراء طلب جديد والتحقق من حفظه في جدول الصندوق الصادر (Outbox) دون توقف النظام، ثم تشغيل الوسيط وترحيل كافة الرسائل بنجاح:
```bash
python tests/Proof/test_rabbitmq_outage_simulation.py
```
* **النتيجة المتوقعة:**
  * `SUCCESS: ZERO MESSAGES LOST DURING RABBITMQ DOWNTIME!`

---

## 7. ملخص النتائج والجاهزية للمناقشة (Deliverables Summary)

| المتطلب من الوثيقة `04.pdf` ومفاهيم المرونة المتقدمة | حالة الإنجاز | آلية الإثبات والاختبار |
| :--- | :---: | :--- |
| **نشر الحدث في RabbitMQ دون انتظار المستخدم** | **مكتمل 100%** | وظيفة `SendOrderConfirmationEmailJob` على طابور `order_emails` عبر RabbitMQ |
| **عامل مستقل يرسل بريداً حقيقياً** | **مكتمل 100%** | حاوية `beershop_order_queue_worker` وإرسال البريد لـ Gmail SMTP و Mailpit متزامناً |
| **تأكيد النشر المتزامن (Publisher Confirms)** | **مكتمل 100%** | `RabbitMQConfirmedQueue` وتأكيد استلام الوسيط عبر `basic.ack` |
| **منع تكرار الإرسال (Idempotent Consumer)** | **مكتمل 100%** | قفل ذري وحقل `confirmation_email_sent_at` واختبار `test_outbox_confirms_deduplication.php` |
| **صندوق الصادر عند انهيار الوسيط (Outbox Pattern)** | **مكتمل 100%** | جدول `outbox_messages` وأمر `outbox:relay` واختبار `test_rabbitmq_outage_simulation.py` |
| **طابور مخصص للرسائل الفاشلة (DLQ)** | **مكتمل 100%** | طابور `order_emails_dlq` واختبار `test_dlq_proof.py` |
| **متابعة الزبون لحالة طلبه لحظياً دون تحديث** | **مكتمل 100%** | قناة `private-order.{id}` وتحديث الشارات والأزرار ديناميكياً |
| **ظهور الطلب فوراً في لوحة المسؤول دون تحديث** | **مكتمل 100%** | قناة `private-admin.orders` في `/showdash` و `/mainorders` |
| **التحقق من هوية وصلاحية المشترك في القنوات** | **مكتمل 100%** | التحقق في `routes/channels.php` واختبار `BroadcastingAuthSecurityTest` |
| **استجابة وتزامن صفحة التاجر لحظياً** | **مكتمل 100%** | قناة `private-seller.orders.{sellerId}` وترتيب الأحدث أولاً |

