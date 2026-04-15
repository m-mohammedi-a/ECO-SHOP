ملف المخططات (SVG) — تعليمات

هذا المجلد يحتوي على:
- `architecture.svg` — ملف SVG يحتوي على مخطط معماري تفصيلي (مكوّنات، ER، تدفق Checkout/Bseller).

تحويل SVG إلى PNG (Windows)

الخيار 1 — باستخدام ImageMagick (magick):
- إن لم يكن مثبتًا، حمِّل ImageMagick وأضف `magick` إلى PATH.
- أمر التحويل من موجه الأوامر (cmd.exe):

    magick convert -density 300 "c:\xampp\htdocs\واد كنيس\eco\docs\architecture.svg" -quality 100 "c:\xampp\htdocs\واد كنيس\eco\docs\architecture.png"

  - `-density 300` يحدّد دقة الطباعة (300 DPI) لنتيجة عالية الجودة.
  - `-quality 100` جودة الضغط (لصيغ JPEG) — هنا PNG بلا خسارة.

الخيار 2 — باستخدام Inkscape (موصى به للنتيجة المتوقعة):
- إن لم يكن مثبتًا، حمّله من https://inkscape.org
- أمر التحويل عبر سطر الأوامر (Inkscape 1.0+):

    inkscape "c:\xampp\htdocs\واد كنيس\eco\docs\architecture.svg" --export-type=png --export-filename="c:\xampp\htdocs\واد كنيس\eco\docs\architecture.png" --export-width=2480

  - بدّل `--export-width` أو استخدم `--export-dpi=300` للحصول على دقة الطباعة المطلوبة.

ملاحظات:
- الملف `architecture.svg` مكتوب بخط Tahoma/Arial؛ إن لم تتوفّر هذه الخطوط على نظامك سيستخدم نظام التشغيل بدائل.
- إذا رغبت، أستطيع توليد PNG هنا ورفعه في المشروع، لكن يتطلب ذلك أدوات تحويل مثبتة في البيئة التي تعمل فيها المساعد (حالياً لا أمتلك واجهة رسومية لتحويل تلقائي داخل هذا السياق). لذا أوفّر لك إرشادات التحويل لتنفّذ محليًا.

هل تريد:
- أن أعدّل الرسم (أضف/أشرح أقسام أخرى) قبل أن تحوّله؟
- أو أضيف نسخة PDF/PNG مُحضّرة وأضعها هنا (سأحتاج إذنًا لتشغيل أدوات تحويل إذا كانت متاحة)؟
