<p align="center">
  <a href="https://repair-production-a67017b0.up.railway.app/"><img src="images/cover-ar.svg" width="100%" alt="نظام إدارة صيانة الحواسيب المحمولة. حاسوب محمول ينفتح إلى أجزائه بينما ينتقل الطلب من الحجز إلى التسليم."></a>
</p>

<p align="center" dir="rtl">
  <a href="https://repair-production-a67017b0.up.railway.app/"><strong>افتح الموقع</strong></a> &nbsp; · &nbsp;
  <a href="https://repair-production-a67017b0.up.railway.app/docs.html">توثيق الواجهة البرمجية</a> &nbsp; · &nbsp;
  <a href="setup.md">التشغيل المحلي</a> &nbsp; · &nbsp;
  <a href="../README.md">English</a>
</p>
<p align="center">
  <a href="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/ci.yml"><img src="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/ci.yml/badge.svg?branch=main" alt="CI on main"></a>
  <a href="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/docker.yml"><img src="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/docker.yml/badge.svg?branch=main" alt="Docker smoke test on main"></a>
</p>

<div dir="rtl">

يطلب العميل صيانة جهازه ويحصل على رقم يتابع به الطلب من استلام الجهاز حتى تسليمه. يعمل موظف الاستقبال والفنّي والعميل على الطلب نفسه، بسجلّ حالة واحد وفاتورة مفصّلة. الموقع ورسائل تحديث الحالة **بالعربية والإنجليزية**.

## طلب واحد وأربعة أدوار

<table>
  <tr>
    <td width="50%" valign="top">
      <p><img src="images/customer-ar.png" alt="صفحة التتبّع: جهاز Latitude 7420 مرّ بالحجز والاستلام والتشخيص والصيانة وهو الآن جاهز"></p>
      <p><strong>العميل</strong><br>يحجز الصيانة ويتابع جهازه برقم الطلب وينزّل الفاتورة بصيغة PDF.</p>
    </td>
    <td width="50%" valign="top">
      <p><img src="images/reception-ar.png" alt="فاتورة صيانة غير مدفوعة بقيمة 75.25 مع زر تسجيل الدفع"></p>
      <p><strong>موظف الاستقبال</strong><br>يؤكّد الحجز أو يسجّل جهازًا دون حجز مسبق، ويعيّن الفنّي ويسجّل الدفع قبل التسليم.</p>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <p><img src="images/technician-ar.png" alt="صفحة طلب لجهاز HP ProBook 450 بانتظار قطعة مع اختيار الحالة التالية"></p>
      <p><strong>الفنّي</strong><br>يستلم الطلب ويسجّل التشخيص والقطع المستخدمة والخدمات، ثم يحدّد أن الجهاز جاهز.</p>
    </td>
    <td width="50%" valign="top">
      <p><img src="images/manager-ar.png" alt="تقرير الإيرادات: فاتورتان مدفوعتان بمجموع 95.25"></p>
      <p><strong>المدير</strong><br>يدير الموظفين والأسعار ورسوم الفحص، ويراجع تقارير المخزون والإيرادات.</p>
    </td>
  </tr>
</table>

*أجزاء من الموقع أثناء تشغيله ببيانات تجريبية.*

## كيف ينتقل الطلب بين الحالات

<p align="center">
  <img src="images/order-path-ar.svg" width="100%" alt="محجوز، تم الاستلام، قيد التشخيص، قيد الصيانة، جاهز، تم التسليم. يمكن أن ينتظر الطلب قطعة أو ينتهي بأن الجهاز غير قابل للإصلاح، ويمكن إلغاؤه قبل أن يصبح جاهزًا، ويأتي التسليم بعد الدفع.">
</p>

- **نمط الحالة (State).** تحدّد [أصناف الحالات](../backend/app/Domain/OrderState.php) الخطوات المسموحة بعد كل حالة، فيلتزم الموقع والخادم بالقواعد نفسها.
- **نمط المراقب (Observer).** يُطلق كل تغيير [حدثًا واحدًا](../backend/app/Events/OrderStatusChanged.php)، ثم يحفظ [المستمعون](../backend/app/Listeners/) السجلّ ويجهّزون رسالة العميل.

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

يتصل [موقع React](../frontend/) بخادم [Laravel](../backend/) الذي يتحقّق من الهوية برموز Sanctum ويحفظ البيانات في MySQL. يفحص GitHub Actions كل طلب دمج، وينشر الفرع `main` على Railway.

| المجال | الروابط |
| :--- | :--- |
| التصميم | [معمارية النظام](architecture.md) · [نموذج البيانات](diagrams/erd.md) · [حالات الاستخدام](diagrams/usecase_diagram.png) |
| التشغيل | [مواصفات الواجهة البرمجية](../frontend/public/openapi.json) · [Docker](docker.md) · [الإشعارات والجدولة](notifications.md) |
| الاختبارات | [اختبارات PHPUnit](../backend/tests/) · [رحلة المتصفّح](../deploy/qa/README.md) · [سجلّ الجودة](qa-verification.md) · [نتائج الفحوصات](https://github.com/A7MADZARO/laptop-repair-management-system/actions) |
| التسليم | [النشر على Railway](phase4.md) · [سيناريو العرض](defense.md) · [دليل المساهمة](../CONTRIBUTING.md) |

يعرض [فهرس المستندات](README.md) كل ملف ومحتواه بالإنجليزية.

## فريق المشروع

<table>
  <tr>
    <td align="center" valign="top" width="280"><a href="https://github.com/A7MADZARO"><img src="https://github.com/A7MADZARO.png?size=160" width="72" alt=""><br><strong>أحمد</strong></a><br>قيادة الفريق وبرمجة الخادم</td>
    <td align="center" valign="top" width="280"><a href="https://github.com/taqio0"><img src="https://github.com/taqio0.png?size=160" width="72" alt=""><br><strong>تقي</strong></a><br>الواجهة وتصميمها</td>
    <td align="center" valign="top" width="280"><a href="https://github.com/Mothannaio"><img src="https://github.com/Mothannaio.png?size=160" width="72" alt=""><br><strong>مثنى</strong></a><br>ضمان الجودة والتوثيق</td>
  </tr>
</table>

</div>
