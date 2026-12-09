<?php

/*
|--------------------------------------------------------------------------
| Paramètres de la boutique
|--------------------------------------------------------------------------
| Chaque champ ci-dessous apparaît automatiquement dans le tableau de bord
| (menu "Paramètres"). Pour ajouter un nouveau réglage, il suffit d'ajouter
| une entrée ici puis de l'utiliser dans une vue avec setting('cle').
|
| Types disponibles : text, textarea, email, url, color, image, toggle, select, number
| 'icon' d'un groupe : nom d'une icône de app/Support/Icons.php
|
| Texte traduisible : ajoutez 'i18n' => ['en' => '…', 'ar' => '…'] (ou 'i18n' => []
| sans traduction d'origine). Des champs Anglais / Arabe apparaissent alors à côté
| du champ français, et setting('cle') renvoie le texte dans la langue du visiteur.
*/

$fonts = [
    'Plus Jakarta Sans' => 'Plus Jakarta Sans (moderne, recommandé)',
    'Poppins' => 'Poppins (moderne)',
    'Inter' => 'Inter (neutre)',
    'Montserrat' => 'Montserrat (géométrique)',
    'Lato' => 'Lato (doux)',
    'Playfair Display' => 'Playfair Display (élégant, recommandé pour les titres)',
    'Lora' => 'Lora (classique)',
    'Cairo' => 'Cairo (compatible arabe)',
    'Tajawal' => 'Tajawal (compatible arabe)',
];

return [
    'settings' => [

        'general' => [
            'label' => 'Général',
            'icon' => 'settings',
            'fields' => [
                'shop_name' => ['label' => 'Nom de la boutique', 'type' => 'text', 'default' => 'Ma Boutique', 'i18n' => []],
                'brand_subtitle' => ['label' => 'Petit texte sous le nom (entête)', 'type' => 'text', 'default' => 'Sélection & style', 'help' => 'Affiché sous le nom de la boutique quand il n\'y a pas de logo.', 'i18n' => [
                    'en' => 'Selection & style',
                    'ar' => 'أناقة واختيار',
                ]],
                'tagline' => ['label' => 'Slogan (titre de l\'onglet et Google)', 'type' => 'text', 'default' => 'Des produits de qualité, choisis avec soin', 'i18n' => [
                    'en' => 'Quality products, carefully selected',
                    'ar' => 'منتجات عالية الجودة، مختارة بعناية',
                ]],
                // 'max' : côté le plus long (px) de l'image enregistrée, pour un site rapide (1600 par défaut)
                'logo' => ['label' => 'Logo', 'type' => 'image', 'max' => 600, 'help' => 'PNG transparent conseillé. Si vide, l\'initiale et le nom de la boutique sont affichés.'],
                'favicon' => ['label' => 'Icône de l\'onglet (favicon)', 'type' => 'image', 'max' => 256, 'help' => 'Image carrée, 64×64 px ou plus.'],
                'currency' => ['label' => 'Devise', 'type' => 'text', 'default' => 'DA', 'i18n' => ['ar' => 'د.ج']],
                'currency_position' => ['label' => 'Position de la devise', 'type' => 'select', 'default' => 'after', 'options' => ['after' => 'Après le prix (1 500 DA)', 'before' => 'Avant le prix (€ 1 500)']],
                'show_prices' => ['label' => 'Afficher les prix sur le site', 'type' => 'toggle', 'default' => '1'],
                'show_views' => ['label' => 'Afficher le nombre de vues sur les fiches produits', 'type' => 'toggle', 'default' => '1', 'help' => 'Chaque nouveau produit commence à 20 vues, puis le compteur augmente à chaque visiteur (modifiable dans la fiche du produit).'],
                'maintenance' => ['label' => 'Mode maintenance', 'type' => 'toggle', 'default' => '0', 'help' => 'Les visiteurs voient une page "Bientôt de retour". Vous, connecté, voyez le site normalement.'],
            ],
        ],

        'languages' => [
            'label' => 'Langues',
            'icon' => 'globe',
            'intro' => 'Le site existe en français, anglais et arabe (de droite à gauche). Vous saisissez tout en français ; les traductions se font à côté de chaque texte : fiches produits, catégories et paramètres. Un texte non traduit s\'affiche en français.',
            'fields' => [
                'default_locale' => ['label' => 'Langue principale du site', 'type' => 'select', 'default' => 'fr', 'options' => ['fr' => 'Français', 'en' => 'Anglais (English)', 'ar' => 'Arabe (العربية)'], 'help' => 'Langue montrée aux visiteurs qui n\'ont pas encore choisi.'],
                'detect_locale' => ['label' => 'Utiliser la langue du téléphone du visiteur', 'type' => 'toggle', 'default' => '1', 'help' => 'À la première visite, si elle fait partie des langues proposées. Sinon, la langue principale est utilisée.'],
                'enable_en' => ['label' => 'Proposer le site en anglais', 'type' => 'toggle', 'default' => '1'],
                'enable_ar' => ['label' => 'Proposer le site en arabe', 'type' => 'toggle', 'default' => '1'],
                'arabic_font' => ['label' => 'Police des textes en arabe', 'type' => 'select', 'default' => 'Cairo', 'options' => [
                    'Cairo' => 'Cairo (moderne)', 'Tajawal' => 'Tajawal (léger)', 'Almarai' => 'Almarai (arrondi)', 'Noto Kufi Arabic' => 'Noto Kufi Arabic (coufique)',
                ]],
            ],
        ],

        'appearance' => [
            'label' => 'Apparence',
            'icon' => 'palette',
            'fields' => [
                'primary_color' => ['label' => 'Couleur principale (boutons, liens, accents)', 'type' => 'color', 'default' => '#2f5d50'],
                'dark_color' => ['label' => 'Couleur des textes', 'type' => 'color', 'default' => '#1b2430'],
                'background_color' => ['label' => 'Couleur de fond', 'type' => 'color', 'default' => '#ffffff'],
                'body_font' => ['label' => 'Police des textes', 'type' => 'select', 'default' => 'Plus Jakarta Sans', 'options' => $fonts],
                'heading_font' => ['label' => 'Police des titres', 'type' => 'select', 'default' => 'Playfair Display', 'options' => $fonts],
                'radius' => ['label' => 'Arrondi des angles', 'type' => 'select', 'default' => '14', 'options' => ['0' => 'Carré', '6' => 'Léger', '14' => 'Arrondi (boutons en pilule)', '24' => 'Très arrondi']],
                'products_per_row' => ['label' => 'Produits par ligne (ordinateur)', 'type' => 'select', 'default' => '4', 'options' => ['2' => '2', '3' => '3', '4' => '4']],
            ],
        ],

        'topbar' => [
            'label' => 'Bandeau du haut',
            'icon' => 'zap',
            'intro' => 'Fine bande d\'information tout en haut de chaque page. Sur téléphone, seul le message est affiché.',
            'fields' => [
                'show_announcement' => ['label' => 'Afficher le bandeau tout en haut du site', 'type' => 'toggle', 'default' => '1'],
                'announcement_text' => ['label' => 'Message (à gauche)', 'type' => 'text', 'default' => 'Livraison rapide disponible dans les 58 wilayas', 'i18n' => [
                    'en' => 'Fast delivery available in all 58 wilayas',
                    'ar' => 'توصيل سريع متوفر إلى 58 ولاية',
                ]],
                'topbar_link' => ['label' => 'Lien du message (facultatif)', 'type' => 'text', 'help' => 'Page ouverte quand on clique sur le message, ex. /produits ou /produits?categorie=maison. Laisser vide : message sans lien.'],
                'topbar_dot' => ['label' => 'Point clignotant devant le message', 'type' => 'toggle', 'default' => '1'],
                'topbar_info_1_icon' => ['label' => 'Info n°1 : icône', 'type' => 'select', 'default' => 'shield-check', 'options' => ['shield-check' => 'Bouclier (confiance)', 'refresh' => 'Échange', 'truck' => 'Livraison', 'banknote' => 'Paiement', 'phone' => 'Téléphone', 'clock' => 'Horaires', 'map-pin' => 'Adresse', 'tag' => 'Promotion', 'sparkles' => 'Nouveauté', 'heart' => 'Cœur', 'package' => 'Colis', 'headphones' => 'Service client', 'check-circle' => 'Validé', 'store' => 'Boutique']],
                'topbar_info_1' => ['label' => 'Info n°1 (à droite) : texte', 'type' => 'text', 'default' => 'Paiement à la livraison', 'help' => 'Laisser vide pour masquer.', 'i18n' => [
                    'en' => 'Cash on delivery',
                    'ar' => 'الدفع عند الاستلام',
                ]],
                'topbar_info_2_icon' => ['label' => 'Info n°2 : icône', 'type' => 'select', 'default' => 'refresh', 'options' => ['shield-check' => 'Bouclier (confiance)', 'refresh' => 'Échange', 'truck' => 'Livraison', 'banknote' => 'Paiement', 'phone' => 'Téléphone', 'clock' => 'Horaires', 'map-pin' => 'Adresse', 'tag' => 'Promotion', 'sparkles' => 'Nouveauté', 'heart' => 'Cœur', 'package' => 'Colis', 'headphones' => 'Service client', 'check-circle' => 'Validé', 'store' => 'Boutique']],
                'topbar_info_2' => ['label' => 'Info n°2 (à droite) : texte', 'type' => 'text', 'default' => 'Échange facile sous 48h', 'help' => 'Laisser vide pour masquer.', 'i18n' => [
                    'en' => 'Easy exchange within 48h',
                    'ar' => 'استبدال سهل خلال 48 ساعة',
                ]],
                'topbar_info_3_icon' => ['label' => 'Info n°3 : icône', 'type' => 'select', 'default' => 'truck', 'options' => ['shield-check' => 'Bouclier (confiance)', 'refresh' => 'Échange', 'truck' => 'Livraison', 'banknote' => 'Paiement', 'phone' => 'Téléphone', 'clock' => 'Horaires', 'map-pin' => 'Adresse', 'tag' => 'Promotion', 'sparkles' => 'Nouveauté', 'heart' => 'Cœur', 'package' => 'Colis', 'headphones' => 'Service client', 'check-circle' => 'Validé', 'store' => 'Boutique']],
                'topbar_info_3' => ['label' => 'Info n°3 (à droite) : texte', 'type' => 'text', 'help' => 'Facultatif. Laisser vide pour masquer.', 'i18n' => []],
                'topbar_style' => ['label' => 'Couleurs du bandeau', 'type' => 'select', 'default' => 'soft', 'options' => ['soft' => 'Claires (teinte douce de la couleur principale)', 'primary' => 'Couleur principale (texte blanc)', 'dark' => 'Sombre (texte blanc)', 'custom' => 'Personnalisées (choisies ci-dessous)']],
                'topbar_bg' => ['label' => 'Couleur de fond (si « Personnalisées »)', 'type' => 'color', 'default' => '#1b2430'],
                'topbar_color' => ['label' => 'Couleur du texte (si « Personnalisées »)', 'type' => 'color', 'default' => '#ffffff'],
            ],
        ],

        'home' => [
            'label' => 'Page d\'accueil',
            'icon' => 'home',
            'fields' => [
                'hero_badge' => ['label' => 'Petite étiquette au-dessus du grand titre', 'type' => 'text', 'default' => 'Nouvelle collection 2026', 'help' => 'Laisser vide pour masquer.', 'i18n' => [
                    'en' => 'New collection 2026',
                    'ar' => 'تشكيلة جديدة 2026',
                ]],
                'hero_title' => ['label' => 'Grand titre', 'type' => 'text', 'default' => 'L\'élégance au quotidien,', 'i18n' => [
                    'en' => 'Everyday elegance,',
                    'ar' => 'الأناقة في كل يوم،',
                ]],
                'hero_title_accent' => ['label' => 'Grand titre — suite (en italique, couleur principale)', 'type' => 'text', 'default' => 'livrée chez vous.', 'i18n' => [
                    'en' => 'delivered to your door.',
                    'ar' => 'تصلكم إلى باب منزلكم.',
                ]],
                'hero_subtitle' => ['label' => 'Texte sous le titre', 'type' => 'textarea', 'default' => 'Découvrez notre sélection exclusive d\'articles pour la maison, de vêtements et d\'accessoires raffinés. Commandez en ligne ou directement sur WhatsApp en toute sérénité.', 'i18n' => [
                    'en' => 'Discover our exclusive selection of homeware, clothing and refined accessories. Order online or directly on WhatsApp with complete peace of mind.',
                    'ar' => 'اكتشفوا تشكيلتنا الحصرية من مستلزمات المنزل والملابس والإكسسوارات الراقية. اطلبوا عبر الموقع أو مباشرة عبر واتساب بكل راحة بال.',
                ]],
                'hero_background' => ['label' => 'Image de fond du bandeau (arrière-plan)', 'type' => 'image', 'max' => 1920, 'help' => 'Grande photo horizontale affichée derrière le texte (1920 px de large conseillé). Elle est atténuée pour que le texte reste lisible.'],
                'hero_background_fade' => ['label' => 'Atténuation de l\'image de fond', 'type' => 'select', 'default' => 'medium', 'options' => ['light' => 'Légère (photo bien visible)', 'medium' => 'Moyenne (recommandé)', 'strong' => 'Forte (photo discrète)']],
                'hero_image' => ['label' => 'Photo dans le cadre (à droite du texte)', 'type' => 'image', 'help' => 'Photo d\'ambiance (portrait ou carré, 1200 px conseillé). Si vide : un fond aux couleurs de la boutique avec son initiale.'],
                'hero_image_label' => ['label' => 'Texte sur la photo — petite ligne', 'type' => 'text', 'default' => 'Notre promesse', 'help' => 'Laisser les deux textes vides pour ne rien afficher sur la photo.', 'i18n' => [
                    'en' => 'Our promise',
                    'ar' => 'وعدنا',
                ]],
                'hero_image_title' => ['label' => 'Texte sur la photo — titre', 'type' => 'text', 'default' => 'Des articles choisis avec soin', 'i18n' => [
                    'en' => 'Carefully chosen items',
                    'ar' => 'منتجات مختارة بعناية',
                ]],
                'hero_image_link' => ['label' => 'Lien du texte sur la photo (facultatif)', 'type' => 'text', 'help' => 'Page ouverte quand on clique sur le texte, ex. /produits. Laisser vide : texte sans lien.'],
                'hero_button_text' => ['label' => 'Texte du bouton principal', 'type' => 'text', 'default' => 'Découvrir la collection', 'i18n' => [
                    'en' => 'Discover the collection',
                    'ar' => 'اكتشفوا التشكيلة',
                ]],
                'hero_button_link' => ['label' => 'Lien du bouton principal', 'type' => 'text', 'default' => '/produits'],
                'hero_proof' => ['label' => 'Phrase de confiance sous les boutons', 'type' => 'text', 'default' => 'Des clients satisfaits partout en Algérie', 'help' => 'Ex. « +1 200 clients satisfaits à travers toute l\'Algérie ». Laisser vide pour masquer.', 'i18n' => [
                    'en' => 'Happy customers all over Algeria',
                    'ar' => 'زبائن راضون في كل أنحاء الجزائر',
                ]],
                'hero_card_title' => ['label' => 'Pastille sur la photo — titre', 'type' => 'text', 'default' => '100 % sécurisé', 'help' => 'Laisser vide pour masquer la pastille.', 'i18n' => [
                    'en' => '100% secure',
                    'ar' => 'آمن 100%',
                ]],
                'hero_card_text' => ['label' => 'Pastille sur la photo — texte', 'type' => 'text', 'default' => 'Payez à la réception', 'i18n' => [
                    'en' => 'Pay on delivery',
                    'ar' => 'ادفعوا عند الاستلام',
                ]],
                'show_features' => ['label' => 'Afficher les 3 points forts', 'type' => 'toggle', 'default' => '1'],
                'feature_1_title' => ['label' => 'Point fort 1 — titre', 'type' => 'text', 'default' => 'Qualité garantie', 'i18n' => ['en' => 'Guaranteed quality', 'ar' => 'جودة مضمونة']],
                'feature_1_text' => ['label' => 'Point fort 1 — texte', 'type' => 'text', 'default' => 'Des produits rigoureusement sélectionnés et contrôlés avec soin avant chaque envoi.', 'i18n' => [
                    'en' => 'Carefully selected products, checked with care before every shipment.',
                    'ar' => 'منتجات مختارة بعناية ومفحوصة بدقة قبل كل إرسال.',
                ]],
                'feature_2_title' => ['label' => 'Point fort 2 — titre', 'type' => 'text', 'default' => 'Livraison rapide 58 wilayas', 'i18n' => ['en' => 'Fast delivery to 58 wilayas', 'ar' => 'توصيل سريع إلى 58 ولاية']],
                'feature_2_text' => ['label' => 'Point fort 2 — texte', 'type' => 'text', 'default' => 'Expédition express à domicile ou en point relais partout en Algérie sous 24 à 72h.', 'i18n' => [
                    'en' => 'Express shipping to your home or a pickup point anywhere in Algeria within 24 to 72 hours.',
                    'ar' => 'شحن سريع إلى المنزل أو إلى نقطة استلام في كل أنحاء الجزائر خلال 24 إلى 72 ساعة.',
                ]],
                'feature_3_title' => ['label' => 'Point fort 3 — titre', 'type' => 'text', 'default' => 'Paiement à la livraison', 'i18n' => ['en' => 'Cash on delivery', 'ar' => 'الدفع عند الاستلام']],
                'feature_3_text' => ['label' => 'Point fort 3 — texte', 'type' => 'text', 'default' => 'Commandez en toute confiance : vous ne réglez votre commande qu\'à la réception.', 'i18n' => [
                    'en' => 'Order with confidence: you only pay when you receive your order.',
                    'ar' => 'اطلبوا بكل ثقة: لا تدفعون إلا عند استلام طلبكم.',
                ]],
                'show_categories' => ['label' => 'Afficher les catégories', 'type' => 'toggle', 'default' => '1'],
                'categories_title' => ['label' => 'Titre de la section catégories', 'type' => 'text', 'default' => 'Nos catégories', 'i18n' => ['en' => 'Our categories', 'ar' => 'أقسامنا']],
                'show_featured' => ['label' => 'Afficher les produits vedettes', 'type' => 'toggle', 'default' => '1'],
                'featured_title' => ['label' => 'Titre des produits vedettes', 'type' => 'text', 'default' => 'Nos coups de cœur', 'i18n' => ['en' => 'Our favourites', 'ar' => 'اختياراتنا المميزة']],
                'show_about' => ['label' => 'Afficher la section « À propos »', 'type' => 'toggle', 'default' => '0'],
                'about_title' => ['label' => 'Titre « À propos »', 'type' => 'text', 'default' => 'Qui sommes-nous ?', 'i18n' => ['en' => 'About us', 'ar' => 'من نحن؟']],
                'about_text' => ['label' => 'Texte « À propos »', 'type' => 'textarea', 'default' => "Nous sommes une boutique passionnée qui vous propose le meilleur de nos produits.\nN'hésitez pas à passer nous voir ou à nous contacter.", 'i18n' => [
                    'en' => "We are a passionate shop offering you the very best of our products.\nFeel free to visit us or get in touch.",
                    'ar' => "نحن متجر شغوف يقدم لكم أفضل منتجاتنا.\nلا تترددوا في زيارتنا أو التواصل معنا.",
                ]],
                'about_image' => ['label' => 'Image « À propos »', 'type' => 'image'],
                'show_contact_block' => ['label' => 'Afficher le bloc « Besoin d\'un conseil ? » (WhatsApp / appel)', 'type' => 'toggle', 'default' => '1'],
                'cta_title' => ['label' => 'Bloc conseil — titre', 'type' => 'text', 'default' => 'Besoin d\'un conseil ou d\'une photo réelle ?', 'i18n' => [
                    'en' => 'Need advice or a real photo?',
                    'ar' => 'تحتاجون إلى نصيحة أو صورة حقيقية؟',
                ]],
                'cta_text' => ['label' => 'Bloc conseil — texte', 'type' => 'textarea', 'default' => 'Notre équipe est disponible 7j/7 sur WhatsApp pour répondre à vos questions, vérifier les tailles disponibles ou enregistrer votre commande en 30 secondes.', 'i18n' => [
                    'en' => 'Our team is available 7 days a week on WhatsApp to answer your questions, check available sizes or take your order in 30 seconds.',
                    'ar' => 'فريقنا متوفر طوال أيام الأسبوع عبر واتساب للإجابة عن أسئلتكم، والتحقق من المقاسات المتوفرة، أو تسجيل طلبكم في 30 ثانية.',
                ]],
            ],
        ],

        'about' => [
            'label' => 'Page « À propos »',
            'icon' => 'info',
            'intro' => 'Page qui présente votre boutique, accessible depuis le menu et le pied de page. Chaque bloc vide est masqué.',
            'fields' => [
                'about_page' => ['label' => 'Afficher la page « À propos »', 'type' => 'toggle', 'default' => '1', 'help' => 'Ajoute « À propos » dans le menu et le pied de page.'],
                'about_page_banner' => ['label' => 'Photo en haut de la page', 'type' => 'image', 'max' => 1920, 'help' => 'Grande photo horizontale (1920 px de large conseillé), atténuée derrière le titre.'],
                'about_page_title' => ['label' => 'Titre', 'type' => 'text', 'default' => 'Notre histoire', 'i18n' => ['en' => 'Our story', 'ar' => 'قصتنا']],
                'about_page_accent' => ['label' => 'Fin du titre (en italique)', 'type' => 'text', 'default' => 'et nos valeurs', 'i18n' => ['en' => 'and our values', 'ar' => 'وقيمنا']],
                'about_page_intro' => ['label' => 'Phrase d\'introduction', 'type' => 'textarea', 'default' => 'Une boutique algérienne qui sélectionne avec soin des articles de qualité, livrés partout dans les 58 wilayas.', 'i18n' => [
                    'en' => 'An Algerian shop carefully selecting quality items, delivered everywhere across the 58 wilayas.',
                    'ar' => 'متجر جزائري ينتقي بعناية منتجات عالية الجودة، مع التوصيل إلى كل الولايات الـ58.',
                ]],
                'about_page_image' => ['label' => 'Photo à côté du texte', 'type' => 'image', 'help' => 'Votre boutique, votre équipe ou vos produits.'],
                'about_page_story_title' => ['label' => 'Titre du texte', 'type' => 'text', 'default' => 'Une boutique née d\'une passion', 'i18n' => ['en' => 'A shop born from a passion', 'ar' => 'متجر وُلد من الشغف']],
                'about_page_story' => ['label' => 'Votre histoire', 'type' => 'richtext', 'default' => '<p>Tout a commencé avec une idée simple : proposer des articles <strong>élégants et de qualité</strong>, à des prix justes, livrés partout en Algérie.</p><p>Chaque produit est choisi avec soin, vérifié avant l\'envoi et accompagné d\'un service client à l\'écoute, avant comme après votre commande.</p>', 'help' => 'Gras, italique et listes possibles avec la barre d\'outils.', 'i18n' => [
                    'en' => '<p>It all started with a simple idea: offering <strong>elegant, quality items</strong> at fair prices, delivered everywhere in Algeria.</p><p>Every product is carefully chosen, checked before shipping and backed by attentive customer service, before and after your order.</p>',
                    'ar' => '<p>بدأ كل شيء بفكرة بسيطة: تقديم منتجات <strong>أنيقة وعالية الجودة</strong> بأسعار عادلة، مع التوصيل إلى كل أنحاء الجزائر.</p><p>نختار كل منتج بعناية، ونتحقق منه قبل الإرسال، ونرافقكم بخدمة زبائن قريبة منكم قبل الطلب وبعده.</p>',
                ]],
                'about_stat_1_value' => ['label' => 'Chiffre clé 1 : valeur', 'type' => 'text', 'default' => '2020', 'help' => 'Ex. année de création. Laisser vide pour masquer.'],
                'about_stat_1_label' => ['label' => 'Chiffre clé 1 : texte', 'type' => 'text', 'default' => 'Année de création', 'i18n' => ['en' => 'Founded in', 'ar' => 'سنة التأسيس']],
                'about_stat_2_value' => ['label' => 'Chiffre clé 2 : valeur', 'type' => 'text', 'default' => '58'],
                'about_stat_2_label' => ['label' => 'Chiffre clé 2 : texte', 'type' => 'text', 'default' => 'Wilayas livrées', 'i18n' => ['en' => 'Wilayas delivered', 'ar' => 'ولاية نوصل إليها']],
                'about_stat_3_value' => ['label' => 'Chiffre clé 3 : valeur', 'type' => 'text', 'default' => '5 000+'],
                'about_stat_3_label' => ['label' => 'Chiffre clé 3 : texte', 'type' => 'text', 'default' => 'Clients satisfaits', 'i18n' => ['en' => 'Happy customers', 'ar' => 'زبون راضٍ']],
                'about_values_title' => ['label' => 'Titre des valeurs', 'type' => 'text', 'default' => 'Ce qui nous engage', 'i18n' => ['en' => 'What we stand for', 'ar' => 'ما نلتزم به']],
                'about_value_1_icon' => ['label' => 'Valeur 1 : icône', 'type' => 'select', 'default' => 'sparkles', 'options' => ['sparkles' => 'Étincelles', 'heart' => 'Cœur', 'truck' => 'Camion de livraison', 'shield-check' => 'Bouclier (confiance)', 'package' => 'Colis', 'users' => 'Équipe', 'store' => 'Boutique', 'headphones' => 'Service client', 'banknote' => 'Paiement', 'refresh' => 'Échange', 'tag' => 'Étiquette', 'check-circle' => 'Validé']],
                'about_value_1_title' => ['label' => 'Valeur 1 : titre', 'type' => 'text', 'default' => 'Qualité sélectionnée', 'i18n' => ['en' => 'Hand-picked quality', 'ar' => 'جودة مختارة']],
                'about_value_1_text' => ['label' => 'Valeur 1 : texte', 'type' => 'textarea', 'default' => 'Chaque article est choisi et vérifié avec soin avant l\'envoi.', 'i18n' => ['en' => 'Every item is carefully chosen and checked before shipping.', 'ar' => 'نختار كل منتج ونتحقق منه بعناية قبل الإرسال.']],
                'about_value_2_icon' => ['label' => 'Valeur 2 : icône', 'type' => 'select', 'default' => 'truck', 'options' => ['sparkles' => 'Étincelles', 'heart' => 'Cœur', 'truck' => 'Camion de livraison', 'shield-check' => 'Bouclier (confiance)', 'package' => 'Colis', 'users' => 'Équipe', 'store' => 'Boutique', 'headphones' => 'Service client', 'banknote' => 'Paiement', 'refresh' => 'Échange', 'tag' => 'Étiquette', 'check-circle' => 'Validé']],
                'about_value_2_title' => ['label' => 'Valeur 2 : titre', 'type' => 'text', 'default' => 'Livraison partout', 'i18n' => ['en' => 'Delivery everywhere', 'ar' => 'توصيل إلى كل مكان']],
                'about_value_2_text' => ['label' => 'Valeur 2 : texte', 'type' => 'textarea', 'default' => 'Dans les 58 wilayas, à domicile ou au bureau, avec paiement à la livraison.', 'i18n' => ['en' => 'To all 58 wilayas, at home or at a delivery office, with cash on delivery.', 'ar' => 'إلى الولايات الـ58، إلى المنزل أو مكتب التوصيل، مع الدفع عند الاستلام.']],
                'about_value_3_icon' => ['label' => 'Valeur 3 : icône', 'type' => 'select', 'default' => 'heart', 'options' => ['sparkles' => 'Étincelles', 'heart' => 'Cœur', 'truck' => 'Camion de livraison', 'shield-check' => 'Bouclier (confiance)', 'package' => 'Colis', 'users' => 'Équipe', 'store' => 'Boutique', 'headphones' => 'Service client', 'banknote' => 'Paiement', 'refresh' => 'Échange', 'tag' => 'Étiquette', 'check-circle' => 'Validé']],
                'about_value_3_title' => ['label' => 'Valeur 3 : titre', 'type' => 'text', 'default' => 'Un service humain', 'i18n' => ['en' => 'A human touch', 'ar' => 'خدمة قريبة منكم']],
                'about_value_3_text' => ['label' => 'Valeur 3 : texte', 'type' => 'textarea', 'default' => 'Une équipe joignable par téléphone et WhatsApp pour vous conseiller.', 'i18n' => ['en' => 'A team you can reach by phone and WhatsApp for advice.', 'ar' => 'فريق متاح عبر الهاتف وواتساب لتقديم النصيحة.']],
                'about_page_faq' => ['label' => 'Afficher les questions fréquentes en bas de la page', 'type' => 'toggle', 'default' => '1'],
                'about_page_cta' => ['label' => 'Afficher le bloc « Une question ? » (WhatsApp / appel)', 'type' => 'toggle', 'default' => '1'],
            ],
        ],

        'pages' => [
            'label' => 'Images des pages',
            'icon' => 'image',
            'intro' => 'Photos affichées en fond, en haut des pages « Nos produits », « Contact », « Mon panier » et « Finaliser ma commande ». Elles sont atténuées pour que le titre reste lisible.',
            'fields' => [
                'products_banner' => ['label' => 'Haut de la page « Nos produits »', 'type' => 'image', 'max' => 1920, 'help' => 'Grande photo horizontale (1920 px de large conseillé). Sur la page d\'une catégorie, l\'image de la catégorie est utilisée si elle en a une.'],
                'contact_banner' => ['label' => 'Haut de la page « Contact »', 'type' => 'image', 'max' => 1920, 'help' => 'Grande photo horizontale (1920 px de large conseillé).'],
                'cart_banner' => ['label' => 'Haut de la page « Mon panier »', 'type' => 'image', 'max' => 1920, 'help' => 'Grande photo horizontale (1920 px de large conseillé).'],
                'checkout_banner' => ['label' => 'Haut de la page « Finaliser ma commande »', 'type' => 'image', 'max' => 1920, 'help' => 'Grande photo horizontale (1920 px de large conseillé).'],
                'banner_fade' => ['label' => 'Atténuation des photos', 'type' => 'select', 'default' => 'medium', 'options' => ['light' => 'Légère (photo bien visible)', 'medium' => 'Moyenne (recommandé)', 'strong' => 'Forte (photo discrète)']],
            ],
        ],

        'contact' => [
            'label' => 'Contact',
            'icon' => 'phone',
            'fields' => [
                'phone' => ['label' => 'Téléphone', 'type' => 'text', 'default' => '0555 00 00 00'],
                'whatsapp' => ['label' => 'Numéro WhatsApp (format international)', 'type' => 'text', 'default' => '213555000000', 'help' => 'Ex. 213555123456 (sans le 0 ni le +). Laisser vide pour masquer WhatsApp.'],
                'whatsapp_message' => ['label' => 'Message WhatsApp pré-rempli', 'type' => 'text', 'default' => 'Bonjour, je souhaite avoir des informations.', 'i18n' => [
                    'en' => 'Hello, I would like some information.',
                    'ar' => 'مرحبًا، أرغب في الحصول على معلومات.',
                ]],
                'whatsapp_reply_time' => ['label' => 'Délai de réponse annoncé (carte WhatsApp)', 'type' => 'text', 'default' => 'Réponse en moins de 15 min', 'help' => 'Laisser vide pour masquer.', 'i18n' => [
                    'en' => 'Reply in under 15 min',
                    'ar' => 'رد في أقل من 15 دقيقة',
                ]],
                'show_whatsapp_button' => ['label' => 'Bouton WhatsApp flottant', 'type' => 'toggle', 'default' => '1'],
                'email' => ['label' => 'E-mail', 'type' => 'email', 'default' => 'contact@maboutique.dz'],
                'address' => ['label' => 'Adresse', 'type' => 'textarea', 'default' => "Rue de la Liberté\nAlger, Algérie", 'i18n' => [
                    'en' => "Rue de la Liberté\nAlgiers, Algeria",
                    'ar' => "شارع الحرية\nالجزائر العاصمة، الجزائر",
                ]],
                'opening_hours' => ['label' => 'Horaires d\'ouverture', 'type' => 'textarea', 'default' => "Samedi – Jeudi : 9h – 19h\nVendredi : fermé", 'i18n' => [
                    'en' => "Saturday – Thursday: 9 am – 7 pm\nFriday: closed",
                    'ar' => "السبت – الخميس: 9:00 – 19:00\nالجمعة: مغلق",
                ]],
                'map_embed' => ['label' => 'Carte Google Maps (page contact)', 'type' => 'textarea', 'help' => 'Sur Google Maps : Partager → Intégrer une carte → copier le code HTML et le coller ici.'],
                'contact_form_enabled' => ['label' => 'Activer le formulaire de contact', 'type' => 'toggle', 'default' => '1'],
                'contact_title' => ['label' => 'Page contact — titre', 'type' => 'text', 'default' => 'Parlons de vos', 'i18n' => [
                    'en' => 'Let\'s talk about your',
                    'ar' => 'لنتحدث عن',
                ]],
                'contact_title_accent' => ['label' => 'Page contact — suite du titre (en italique, couleur principale)', 'type' => 'text', 'default' => 'envies & commandes.', 'i18n' => [
                    'en' => 'wishes & orders.',
                    'ar' => 'رغباتكم وطلباتكم.',
                ]],
                'contact_intro' => ['label' => 'Page contact — texte d\'introduction', 'type' => 'textarea', 'default' => 'Une question sur un article, une demande de taille, un suivi de livraison ou une commande personnalisée ? Notre équipe vous répond rapidement.', 'i18n' => [
                    'en' => 'A question about an item, a size request, delivery tracking or a custom order? Our team will get back to you quickly.',
                    'ar' => 'سؤال عن منتج، طلب مقاس، متابعة توصيل أو طلب خاص؟ فريقنا يرد عليكم بسرعة.',
                ]],
                'shipping_text' => ['label' => 'Page contact — carte « Expédition & retours »', 'type' => 'textarea', 'default' => 'Livraison à domicile ou au bureau (Stop Desk) dans les 58 wilayas d\'Algérie. Paiement cash à la réception du colis.', 'help' => 'Laisser vide pour masquer la carte.', 'i18n' => [
                    'en' => 'Home or office (Stop Desk) delivery to all 58 wilayas of Algeria. Cash payment when you receive your parcel.',
                    'ar' => 'توصيل إلى المنزل أو إلى المكتب (Stop Desk) في 58 ولاية جزائرية. الدفع نقدًا عند استلام الطرد.',
                ]],
                'show_faq' => ['label' => 'Afficher les questions fréquentes sur la page Contact', 'type' => 'toggle', 'default' => '1', 'help' => 'Les questions se gèrent dans le menu « Questions fréquentes » du tableau de bord.'],
            ],
        ],

        'delivery' => [
            'label' => 'Livraison',
            'icon' => 'truck',
            'intro' => 'Modes de livraison proposés à la commande. La liste des bureaux (stop desk) se gère dans « Bureaux de livraison » du menu.',
            'fields' => [
                'delivery_home' => ['label' => 'Livraison à domicile', 'type' => 'toggle', 'default' => '1', 'help' => 'Le colis est livré à l\'adresse du client.'],
                'delivery_fee' => ['label' => 'Frais de livraison (par défaut)', 'type' => 'number', 'help' => 'Montant ajouté à chaque commande. Chaque produit peut avoir ses propres frais ou la livraison incluse (fiche du produit → Livraison). Laisser vide si vous annoncez les frais par téléphone.'],
                'free_delivery_from' => ['label' => 'Livraison offerte à partir de', 'type' => 'number', 'help' => 'Montant du panier à partir duquel la livraison est gratuite. Laisser vide pour ne jamais l\'offrir.'],
                'delivery_office' => ['label' => 'Livraison au bureau (stop desk)', 'type' => 'toggle', 'default' => '1', 'help' => 'Le client retire son colis dans un de vos bureaux de livraison. Proposé seulement s\'il y a au moins un bureau actif.'],
                'office_fee' => ['label' => 'Frais de livraison au bureau (par défaut)', 'type' => 'number', 'help' => 'Souvent moins cher qu\'à domicile. Chaque bureau peut avoir son propre tarif. Vide : mêmes frais qu\'à domicile.'],
                'checkout_daira' => ['label' => 'Daïra à la commande', 'type' => 'select', 'default' => 'required', 'options' => ['required' => 'Obligatoire', 'optional' => 'Facultative', 'hidden' => 'Ne pas la demander'], 'help' => 'Champ affiché à côté de la wilaya.'],
            ],
        ],
        'orders' => [
            'label' => 'Panier & commandes',
            'icon' => 'shopping-cart',
            'fields' => [
                'cart_enabled' => ['label' => 'Activer le panier et la commande en ligne', 'type' => 'toggle', 'default' => '1', 'help' => 'Désactivé : les visiteurs commandent seulement par WhatsApp, téléphone ou formulaire de contact.'],
                'checkout_intro' => ['label' => 'Texte affiché sur la page de commande', 'type' => 'textarea', 'default' => 'Paiement à la livraison. Nous vous appelons pour confirmer la commande avant l\'envoi.', 'i18n' => [
                    'en' => 'Cash on delivery. We will call you to confirm the order before shipping.',
                    'ar' => 'الدفع عند الاستلام. سنتصل بكم لتأكيد الطلب قبل الإرسال.',
                ]],
                'order_success_text' => ['label' => 'Message de remerciement après la commande', 'type' => 'textarea', 'default' => 'Merci ! Votre commande a bien été enregistrée. Nous vous appelons très vite pour la confirmer.', 'i18n' => [
                    'en' => 'Thank you! Your order has been received. We will call you very soon to confirm it.',
                    'ar' => 'شكرًا! تم تسجيل طلبكم بنجاح. سنتصل بكم قريبًا جدًا لتأكيده.',
                ]],
                'checkout_nin' => ['label' => 'Numéro d\'identification nationale (NIN) à la commande', 'type' => 'select', 'default' => 'required', 'options' => ['required' => 'Obligatoire', 'optional' => 'Facultatif', 'hidden' => 'Ne pas le demander'], 'help' => '18 chiffres, au dos de la carte d\'identité biométrique. Affiché dans la commande, le bon de commande PDF et l\'export.'],
                'order_whatsapp' => ['label' => 'Proposer aussi de commander par WhatsApp', 'type' => 'toggle', 'default' => '1', 'help' => 'Ajoute un bouton qui envoie le contenu du panier sur votre WhatsApp.'],
                'low_stock' => ['label' => 'Alerte « stock faible » à partir de', 'type' => 'number', 'default' => '3', 'help' => 'Quand il reste ce nombre d\'articles ou moins, vous êtes prévenu dans le tableau de bord et le site affiche « Plus que 3 en stock ».'],
                'weekly_goal' => ['label' => 'Objectif de ventes sur 7 jours', 'type' => 'number', 'default' => '60000', 'help' => 'Affiché sous le chiffre d\'affaires de la semaine, avec une barre de progression. Laisser vide pour la masquer.'],
            ],
        ],

        'social' => [
            'label' => 'Réseaux sociaux',
            'icon' => 'share',
            'fields' => [
                'facebook' => ['label' => 'Facebook (lien)', 'type' => 'url'],
                'instagram' => ['label' => 'Instagram (lien)', 'type' => 'url'],
                'tiktok' => ['label' => 'TikTok (lien)', 'type' => 'url'],
                'youtube' => ['label' => 'YouTube (lien)', 'type' => 'url'],
            ],
        ],

        'seo' => [
            'label' => 'Référencement & pied de page',
            'icon' => 'search',
            'fields' => [
                'meta_title' => ['label' => 'Titre pour Google', 'type' => 'text', 'help' => 'Si vide : nom de la boutique + slogan.', 'i18n' => []],
                'meta_description' => ['label' => 'Description pour Google', 'type' => 'textarea', 'default' => 'Découvrez nos produits et contactez-nous pour commander.', 'i18n' => [
                    'en' => 'Discover our products and contact us to order.',
                    'ar' => 'اكتشفوا منتجاتنا وتواصلوا معنا للطلب.',
                ]],
                'footer_text' => ['label' => 'Texte du pied de page (sous le nom)', 'type' => 'textarea', 'default' => 'Votre boutique en ligne de confiance en Algérie. Des articles élégants pour sublimer votre intérieur et votre style, livrés dans les 58 wilayas.', 'i18n' => [
                    'en' => 'Your trusted online shop in Algeria. Elegant pieces to enhance your home and your style, delivered to all 58 wilayas.',
                    'ar' => 'متجركم الإلكتروني الموثوق في الجزائر. منتجات أنيقة تضفي لمسة جمال على منزلكم وأسلوبكم، مع التوصيل إلى 58 ولاية.',
                ]],
            ],
        ],
    ],

    // Choix « Sujet de votre demande » du formulaire de contact (traduits dans lang/*.json)
    'contact_subjects' => [
        'product' => 'Information sur un produit',
        'size' => 'Demande de taille',
        'order' => 'Suivi de commande',
        'custom' => 'Commande personnalisée',
        'other' => 'Autre demande',
    ],

    // Graisses disponibles sur Google Fonts quand elles diffèrent de 400;500;600;700
    'font_weights' => [
        'Lato' => '400;700',
        'Tajawal' => '400;500;700',
        'Almarai' => '400;700',
    ],

    // Wilayas proposées dans les formulaires (commande, contact).
    'wilayas' => [
        'Adrar', 'Chlef', 'Laghouat', 'Oum El Bouaghi', 'Batna', 'Béjaïa', 'Biskra', 'Béchar', 'Blida', 'Bouira',
        'Tamanrasset', 'Tébessa', 'Tlemcen', 'Tiaret', 'Tizi Ouzou', 'Alger', 'Djelfa', 'Jijel', 'Sétif', 'Saïda',
        'Skikda', 'Sidi Bel Abbès', 'Annaba', 'Guelma', 'Constantine', 'Médéa', 'Mostaganem', 'M\'Sila', 'Mascara', 'Ouargla',
        'Oran', 'El Bayadh', 'Illizi', 'Bordj Bou Arréridj', 'Boumerdès', 'El Tarf', 'Tindouf', 'Tissemsilt', 'El Oued', 'Khenchela',
        'Souk Ahras', 'Tipaza', 'Mila', 'Aïn Defla', 'Naâma', 'Aïn Témouchent', 'Ghardaïa', 'Relizane', 'Timimoun', 'Bordj Badji Mokhtar',
        'Ouled Djellal', 'Béni Abbès', 'In Salah', 'In Guezzam', 'Touggourt', 'Djanet', 'El M\'Ghair', 'El Meniaa',
    ],
    'wilayas_ar' => [
        'أدرار', 'الشلف', 'الأغواط', 'أم البواقي', 'باتنة', 'بجاية', 'بسكرة', 'بشار', 'البليدة', 'البويرة',
        'تمنراست', 'تبسة', 'تلمسان', 'تيارت', 'تيزي وزو', 'الجزائر', 'الجلفة', 'جيجل', 'سطيف', 'سعيدة',
        'سكيكدة', 'سيدي بلعباس', 'عنابة', 'قالمة', 'قسنطينة', 'المدية', 'مستغانم', 'المسيلة', 'معسكر', 'ورقلة',
        'وهران', 'البيض', 'إليزي', 'برج بوعريريج', 'بومرداس', 'الطارف', 'تندوف', 'تيسمسيلت', 'الوادي', 'خنشلة',
        'سوق أهراس', 'تيبازة', 'ميلة', 'عين الدفلى', 'النعامة', 'عين تموشنت', 'غرداية', 'غليزان', 'تيميمون', 'برج باجي مختار',
        'أولاد جلال', 'بني عباس', 'عين صالح', 'عين قزام', 'تقرت', 'جانت', 'المغير', 'المنيعة',
    ],
];
