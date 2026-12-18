<p align="center">
  <img src="images/cover.svg" width="100%" alt="نظام إدارة صيانة الحواسيب المحمولة">
</p>

<p align="center">
  <a href="https://repair-production-a67017b0.up.railway.app/"><strong>افتح التطبيق</strong></a> &nbsp; · &nbsp;
  <a href="https://repair-production-a67017b0.up.railway.app/docs.html">Swagger UI</a> &nbsp; · &nbsp;
  <a href="setup.md">التشغيل المحلي</a> &nbsp; · &nbsp;
  <a href="../README.md">English</a>
</p>
<p align="center">
  <a href="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/ci.yml"><img src="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/ci.yml/badge.svg?branch=main" alt="CI on main"></a>
  <a href="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/docker.yml"><img src="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/docker.yml/badge.svg?branch=main" alt="Docker smoke test on main"></a>
</p>

<div dir="rtl">

يطلب العميل صيانة جهازه ويحصل على رقم يتابع به الطلب من استلام الجهاز حتى تسليمه. يسجّل الفنّي التشخيص والقطع المستخدمة، ويطّلع العميل على سجلّ الحالة والفاتورة المفصّلة. تتوفّر الواجهة ورسائل تحديث الحالة **بالعربية والإنجليزية**.

## جولة في مركز الصيانة

<p align="center">
  <a href="images/services-ar.png"><img width="49%" src="images/services-ar.png" alt="البحث في ست خدمات تشمل إصلاح الشاشة والبطارية وتشخيص الأعطال"></a>
  <a href="images/tracking-ar.png"><img width="49%" src="images/tracking-ar.png" alt="سجلّ طلب صيانة من الحجز إلى جاهزية الجهاز للاستلام"></a>
</p>

*اختيار الخدمة وتتبّع الطلب في تجربة محلية ببيانات تجريبية.*

| الدور | المهام |
| :--- | :--- |
| **العميل** | يحجز الصيانة ويتابع جهازه برقم الطلب وينزّل الفاتورة بصيغة PDF. |
| **موظف الاستقبال** | يؤكّد الحجز أو يسجّل جهازًا دون حجز مسبق، ويعيّن الفنّي ويسجّل الدفع قبل التسليم. |
| **الفنّي** | يستلم الطلب ويسجّل التشخيص وأجرة العمل والقطع المستخدمة ويحدّث حالة الجهاز. |
| **المدير** | يدير حسابات الموظفين ويضبط رسوم الفحص ويراجع تقارير الإيرادات. |

## تشغيل المشروع محليًا

بعد تثبيت Git وDocker Compose، شغّل الأوامر التالية في الطرفية.

</div>

```sh
git clone https://github.com/A7MADZARO/laptop-repair-management-system.git
cd laptop-repair-management-system
docker compose up --build -d --wait --wait-timeout 300
```

<div dir="rtl">

افتح [التطبيق](http://localhost:5173) وسجّل حساب عميل. ستجد رسالة التفعيل في [صندوق البريد المحلي](http://localhost:8025). لتجربة الأدوار الأربعة، اتّبع [دليل إعداد الحسابات التجريبية](setup.md).

## دليل المشروع

تتصل [واجهة React](../frontend/) بخادم [Laravel](../backend/) الذي يستخدم Sanctum للتحقّق من الهوية ويحفظ بيانات الصيانة في MySQL. تحدّد [قواعد انتقال الحالة](../backend/app/Domain/OrderState.php) الخطوة التالية لكل طلب، ويتولّى [مستمعو الأحداث](../backend/app/Listeners/) تسجيل التغييرات وجدولة رسائل البريد.

| المجال | الروابط |
| :--- | :--- |
| التصميم | [معمارية النظام](diagrams/architecture.png) · [نموذج البيانات](diagrams/erd.png) · [حالات الاستخدام](diagrams/usecase_diagram.png) |
| التشغيل | [مواصفات الواجهة البرمجية](../frontend/public/openapi.json) · [Docker](docker.md) · [الإشعارات والجدولة](notifications.md) |
| الاختبارات | [اختبارات الوظائف](../backend/tests/Feature/) · [اختبارات المتصفّح](../deploy/qa/README.md) · [نتائج الفحوصات](https://github.com/A7MADZARO/laptop-repair-management-system/actions) |
| التسليم | [النشر على Railway](phase4.md) · [سيناريو العرض](defense.md) · [دليل المساهمة](../CONTRIBUTING.md) |

## فريق المشروع

[أحمد](https://github.com/A7MADZARO) · [تقي](https://github.com/taqio0) · [مثنى](https://github.com/Mothannaio)

</div>
