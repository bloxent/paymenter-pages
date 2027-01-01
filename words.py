# The newer words of Pages (w.php), in seven languages.
import os
L = ['en', 'ar', 'de', 'es', 'fr', 'ru', 'zh']
W = {
'comments': ('{0} Comments|{1} One comment|[2,*] :count comments', '{0} التعليقات|{1} تعليق واحد|[2,*] :count تعليقات', '{0} Kommentare|{1} Ein Kommentar|[2,*] :count Kommentare', '{0} Comentarios|{1} Un comentario|[2,*] :count comentarios', '{0} Commentaires|{1} Un commentaire|[2,*] :count commentaires', '{0} Комментарии|{1} Один комментарий|[2,*] Комментариев: :count', '{0} 评论|{1} 1 条评论|[2,*] :count 条评论'),
'comment': ('Your comment', 'تعليقك', 'Dein Kommentar', 'Tu comentario', 'Ton commentaire', 'Ваш комментарий', '您的评论'),
'say': ('Send', 'إرسال', 'Senden', 'Enviar', 'Envoyer', 'Отправить', '发送'),
'waits': ('Thank you. Others see it as soon as we have looked at it.', 'شكراً لك. سيراه الآخرون بعد أن نراجعه.', 'Danke. Andere sehen ihn, sobald wir ihn angesehen haben.', 'Gracias. Los demás lo verán cuando lo hayamos revisado.', 'Merci. Les autres le verront dès que nous l’aurons relu.', 'Спасибо. Другие увидят его после проверки.', '谢谢。我们查看后其他人就能看到。'),
'waiting': ('Only you see this for now', 'أنت وحدك ترى هذا الآن', 'Noch siehst nur du das', 'Por ahora solo lo ves tú', 'Toi seul le vois pour l’instant', 'Пока видите только вы', '目前仅您可见'),
'sign_in': ('Sign in to write a comment', 'سجّل الدخول لكتابة تعليق', 'Melde dich an, um zu kommentieren', 'Inicia sesión para comentar', 'Connecte-toi pour commenter', 'Войдите, чтобы оставить комментарий', '登录后发表评论'),
'team': ('from :shop', 'من :shop', 'von :shop', 'de :shop', 'de :shop', 'от :shop', '来自 :shop'),
'somebody': ('Somebody', 'أحد الزبائن', 'Jemand', 'Alguien', 'Quelqu’un', 'Кто-то', '某位用户'),
'away': ('Take it back', 'حذف التعليق', 'Zurücknehmen', 'Retirarlo', 'Le retirer', 'Удалить', '撤回'),
'sure': ('Delete your comment?', 'هل تريد حذف تعليقك؟', 'Deinen Kommentar löschen?', '¿Borrar tu comentario?', 'Supprimer ton commentaire ?', 'Удалить ваш комментарий?', '删除您的评论？'),
'older': ('Show more', 'عرض المزيد', 'Mehr zeigen', 'Mostrar más', 'Afficher plus', 'Показать ещё', '显示更多'),
'slow': ('That was often. Try again a little later.', 'محاولات كثيرة. حاول لاحقاً.', 'Das war oft. Versuche es etwas später.', 'Han sido muchas veces. Inténtalo más tarde.', 'C’était beaucoup. Réessaie un peu plus tard.', 'Слишком часто. Попробуйте чуть позже.', '次数过多，请稍后再试。'),
'over': ('This link is over', 'انتهت صلاحية هذا الرابط', 'Dieser Link ist abgelaufen', 'Este enlace ha terminado', 'Ce lien n’est plus valable', 'Эта ссылка больше не действует', '此链接已失效'),
'over_text': ('It was only for a while, or for a certain number of people.', 'كان متاحاً لفترة محددة أو لعدد محدد من الأشخاص.', 'Er galt nur für eine Zeit oder für eine bestimmte Zahl von Leuten.', 'Era solo por un tiempo o para cierto número de personas.', 'Il ne valait que pour un temps ou pour un certain nombre de personnes.', 'Она действовала ограниченное время или для ограниченного числа людей.', '它只在一段时间内或对一定人数有效。'),
'home': ('To the start page', 'إلى الصفحة الرئيسية', 'Zur Startseite', 'A la página de inicio', 'Vers l’accueil', 'На главную', '返回首页'),
'closed': ('This link has a password', 'هذا الرابط محمي بكلمة مرور', 'Dieser Link hat ein Passwort', 'Este enlace tiene contraseña', 'Ce lien a un mot de passe', 'Ссылка защищена паролем', '此链接需要密码'),
'password': ('Password', 'كلمة المرور', 'Passwort', 'Contraseña', 'Mot de passe', 'Пароль', '密码'),
'open': ('Open', 'فتح', 'Öffnen', 'Abrir', 'Ouvrir', 'Открыть', '打开'),
'wrong': ('This password is not right.', 'كلمة المرور غير صحيحة.', 'Dieses Passwort stimmt nicht.', 'La contraseña no es correcta.', 'Ce mot de passe est faux.', 'Неверный пароль.', '密码不正确。'),
'skip': ('Skip', 'تخطٍّ', 'Überspringen', 'Saltar', 'Passer', 'Пропустить', '跳过'),
'back': ('Back', 'رجوع', 'Zurück', 'Atrás', 'Retour', 'Назад', '上一步'),
'next': ('Next', 'التالي', 'Weiter', 'Siguiente', 'Suivant', 'Далее', '下一步'),
'done': ('Done', 'تم', 'Fertig', 'Listo', 'Terminé', 'Готово', '完成'),
'tour_name': ('First tour', 'الجولة الأولى', 'Erste Führung', 'Primera visita', 'Première visite', 'Первое знакомство', '新手导览'),
'tour_hello': ('Welcome', 'أهلاً بك', 'Willkommen', 'Te damos la bienvenida', 'Bienvenue', 'Добро пожаловать', '欢迎'),
'tour_hello_text': ('We show you in a few steps where everything is.', 'نريك في خطوات قليلة مكان كل شيء.', 'Wir zeigen dir in wenigen Schritten, wo alles ist.', 'Te enseñamos en pocos pasos dónde está todo.', 'Nous te montrons en quelques étapes où tout se trouve.', 'За несколько шагов покажем, где что находится.', '几步带您了解各项功能的位置。'),
'tour_services': ('Your services', 'خدماتك', 'Deine Dienste', 'Tus servicios', 'Tes services', 'Ваши услуги', '您的服务'),
'tour_services_text': ('What you ordered stands here. Open it to manage, extend or change it.', 'هنا ما طلبته. افتحه لإدارته أو تمديده أو تغييره.', 'Hier steht, was du bestellt hast. Öffne es, um es zu verwalten, zu verlängern oder zu ändern.', 'Aquí está lo que has pedido. Ábrelo para gestionarlo, ampliarlo o cambiarlo.', 'Ce que tu as commandé se trouve ici. Ouvre-le pour le gérer, le prolonger ou le changer.', 'Здесь всё, что вы заказали. Откройте, чтобы управлять, продлить или изменить.', '您订购的内容都在这里，打开即可管理、续期或更改。'),
'tour_invoices': ('Your bills', 'فواتيرك', 'Deine Rechnungen', 'Tus facturas', 'Tes factures', 'Ваши счета', '您的账单'),
'tour_invoices_text': ('All bills, open and paid. You can pay and download them here.', 'كل الفواتير المفتوحة والمدفوعة. يمكنك الدفع والتنزيل من هنا.', 'Alle Rechnungen, offene und bezahlte. Hier kannst du sie bezahlen und herunterladen.', 'Todas las facturas, abiertas y pagadas. Aquí puedes pagarlas y descargarlas.', 'Toutes les factures, ouvertes et payées. Tu peux les payer et les télécharger ici.', 'Все счета, открытые и оплаченные. Здесь их можно оплатить и скачать.', '所有未付和已付账单，可在此付款和下载。'),
'tour_tickets': ('Help', 'المساعدة', 'Hilfe', 'Ayuda', 'Aide', 'Помощь', '帮助'),
'tour_tickets_text': ('Something does not work? Write to us here, and you see our answer in the same place.', 'شيء لا يعمل؟ راسلنا من هنا وسترى ردّنا في المكان نفسه.', 'Etwas geht nicht? Schreib uns hier, und du siehst unsere Antwort am selben Ort.', '¿Algo no funciona? Escríbenos aquí y verás nuestra respuesta en el mismo sitio.', 'Quelque chose ne marche pas ? Écris-nous ici, tu verras notre réponse au même endroit.', 'Что-то не работает? Напишите нам здесь, ответ появится там же.', '遇到问题？在这里联系我们，回复也会显示在此处。'),
'tour_account': ('Your account', 'حسابك', 'Dein Konto', 'Tu cuenta', 'Ton compte', 'Ваш аккаунт', '您的账户'),
'tour_account_text': ('Your address, your password and the second step for signing in.', 'عنوانك وكلمة مرورك والخطوة الثانية لتسجيل الدخول.', 'Deine Adresse, dein Passwort und der zweite Schritt beim Anmelden.', 'Tu dirección, tu contraseña y el segundo paso para entrar.', 'Ton adresse, ton mot de passe et la deuxième étape de connexion.', 'Ваш адрес, пароль и второй шаг для входа.', '您的地址、密码和登录二次验证。'),
}
here = os.path.dirname(os.path.abspath(__file__)) + '/BloxentPages/lang/'
for at, l in enumerate(L):
    lines = [f"    '{key}' => '{said[at]}'," for key, said in W.items() if len(said) == 7 and "'" not in said[at]]
    assert len(lines) == len(W), (l, [k for k, s in W.items() if len(s) != 7 or "'" in s[at]])
    open(here + l + '/w.php', 'w', encoding='utf8', newline='\n').write("<?php\n\nreturn [\n" + '\n'.join(lines) + "\n];\n")
print(len(W), 'words')
