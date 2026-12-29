<?php

declare(strict_types=1);

/**
 * İlk kurulumda isteğe bağlı demo içerik (kategoriler, yazılar, sayfalar).
 * Installer ve testler tarafından kullanılır.
 */

return [
    'categories' => [
        ['name' => 'Rehber', 'slug' => 'rehber', 'description' => 'Uygulamalı rehberler ve kontrol listeleri.'],
        ['name' => 'Web Geliştirme', 'slug' => 'web-gelistirme', 'description' => 'PHP, veritabanı ve ön yüz geliştirme üzerine yazılar.'],
        ['name' => 'Yapay Zekâ ve SEO', 'slug' => 'yapay-zeka-seo', 'description' => 'Arama motorları ve yapay zekâ asistanları için içerik optimizasyonu.'],
    ],
    'posts' => [
        [
            'type' => 'post',
            'title' => 'PHP ile Hafif Bir CMS Nasıl Kurulur?',
            'slug' => 'php-ile-hafif-cms-nasil-kurulur',
            'category' => 'web-gelistirme',
            'is_headline' => true,
            'days_ago' => 2,
            'seo_title' => '',
            'seo_description' => 'Çerçeve kullanmadan PHP 8, PDO ve SQLite ile güvenli bir içerik yönetim sisteminin temel katmanlarını kurun.',
            'excerpt' => 'Çerçeve kullanmadan PHP 8, PDO ve SQLite ile güvenli bir içerik yönetim sisteminin temel katmanlarını kurun.',
            'content' => <<<'HTML'
<p>Bir web sitesini yönetmek için büyük bir çerçeveye ihtiyacınız olmayabilir. PHP 8 ile yazılmış, tek giriş noktası olan bir uygulama; yönlendirme, veritabanı ve görünüm katmanlarını birkaç dosyada toplar. Bu yaklaşım hem öğrenmeyi kolaylaştırır hem de sunucuda daha az kaynak tüketir.</p>
<p>Bu yazıda Tamio adını verdiğimiz yapının temel parçalarına bakıyoruz: ön denetleyici, yönlendirici, PDO tabanlı veri erişimi ve şablonlar.</p>
<h2>Tek giriş noktası ve yönlendirme</h2>
<p>Tüm istekler <code>public/index.php</code> dosyasından geçer. Yönlendirici, adres kalıplarını denetleyici eylemlerine eşler. Böylece her sayfa için ayrı bir PHP dosyası oluşturmak gerekmez ve bağlantılar temiz kalır.</p>
<h2>Veritabanı erişimi</h2>
<p>Veritabanı sorguları PDO hazırlanmış ifadeleriyle çalıştırılır. Kullanıcıdan gelen hiçbir değer doğrudan SQL metnine eklenmez. Bu alışkanlık, SQL enjeksiyonu riskini ortadan kaldırır.</p>
<ul>
<li>Bağlantı ayarları tek bir yapılandırma dosyasında toplanır.</li>
<li>Her sorgu parametre bağlar.</li>
<li>Tablolar ilk çalıştırmada şema dosyasından oluşturulur.</li>
</ul>
<h2>Güvenlik alışkanlıkları</h2>
<p>Şablonlarda tüm çıktılar kaçışlanır. Yönetici içeriği kaydederken beyaz listeyle temizlenir. Oturum çerezleri HttpOnly ve SameSite=Lax olarak ayarlanır; formlarda CSRF belirteci bulunur.</p>
<p>Sonuç olarak küçük ama güvenli bir temel elde edersiniz. Üzerine kategori, sayfa, ayarlar ve reklam alanları gibi modülleri eklemek birkaç dosyadan ibarettir.</p>
HTML,
        ],
        [
            'type' => 'post',
            'title' => 'AdSense Uyumlu Reklam Yerleşimi: 7 Temel Kural',
            'slug' => 'adsense-uyumlu-reklam-yerlesimi',
            'category' => 'rehber',
            'days_ago' => 4,
            'seo_title' => '',
            'seo_description' => 'AdSense politikalarına uygun reklam alanları nasıl yerleştirilir? İşaretleme, yerleşim, yükseklik ayırma ve ads.txt hakkında 7 kural.',
            'excerpt' => 'AdSense politikalarına uygun reklam alanları nasıl yerleştirilir? İşaretleme, yerleşim, yükseklik ayırma ve ads.txt hakkında 7 kural.',
            'content' => <<<'HTML'
<p>Reklam geliri, iyi bir okuma deneyimini bozmadan elde edilebilir. AdSense politikaları reklamların içerikten ayırt edilebilir olmasını ve kullanıcıyı yanıltmamasını ister.</p>
<p>Tamio, reklam alanlarını yerleşim adlarıyla yönetir: üst alan, ana sayfa akışı, yazı içi, kenar çubuğu ve alt alan. Her alan yönetim panelinden ayrı ayrı açılıp kapatılabilir.</p>
<h2>Yedi temel kural</h2>
<ul>
<li>Her reklamı “Reklam” etiketiyle açıkça işaretleyin.</li>
<li>İçeriğin ilk paragrafından önce reklam koymayın.</li>
<li>Reklam kutusu için en az yükseklik ayırın; böylece sayfa zıplamaz (CLS).</li>
<li>Tıklamayı teşvik eden metin, ok veya sahte düğme kullanmayın.</li>
<li>Aynı sayfada çok fazla reklam birimi göstermeyin.</li>
<li>Mobilde reklamların içeriği kapatmasına izin vermeyin.</li>
<li><code>ads.txt</code> dosyasını güncel tutun.</li>
</ul>
<h2>Yazı içi reklam</h2>
<p>Yazı içi reklam ikinci paragraftan sonra eklenir. Bu, okurun konuya girmesini bekler ve hem okur hem reklamveren için daha iyi bir deneyim sunar.</p>
<p>Reklam kodu yalnızca yayıncı kimliği girildiğinde yüklenir. Yerleşimlerde reklam birimi kimlikleri ayrı ayrı tanımlanır. Yer tutucu modu, geliştirme sırasında kutuların nerede görüneceğini gösterir; canlıya çıkmadan önce kapatılmalıdır.</p>
HTML,
        ],
        [
            'type' => 'post',
            'title' => 'LLM Aramaları için llms.txt ve Yapılandırılmış İçerik',
            'slug' => 'llm-aramalari-llms-txt',
            'category' => 'yapay-zeka-seo',
            'days_ago' => 6,
            'seo_title' => '',
            'seo_description' => 'Yapay zekâ asistanları sitenizi doğru okusun diye llms.txt, Markdown sürümleri, robots.txt ve JSON-LD yapılandırılmış veri nasıl kullanılır?',
            'excerpt' => 'Yapay zekâ asistanları sitenizi doğru okusun diye llms.txt, Markdown sürümleri, robots.txt ve JSON-LD nasıl kullanılır?',
            'content' => <<<'HTML'
<p>Arama motorları artık sayfaları yalnızca sıralamıyor; yanıt motorları içeriği okuyup özetliyor. İçeriğinizin bu sistemler tarafından doğru anlaşılması için temiz HTML, yapılandırılmış veri ve makine okuyabilir bir özet gerekir.</p>
<p><code>llms.txt</code>, sitenizin önemli sayfalarını ve yazılarını kısa açıklamalarla listeleyen düz metin dosyasıdır. Kök dizinde <code>/llms.txt</code> adresinde yayınlanır.</p>
<h2>llms.txt içinde neler olmalı?</h2>
<ul>
<li>Bir H1 başlığı ve site adı</li>
<li>Kısa bir özet (blockquote)</li>
<li>Sayfaların, kategorilerin ve yazıların bağlantıları</li>
<li>RSS, site haritası ve tam metin bağlantıları</li>
</ul>
<p>Her yazının adresinin sonuna <code>.md</code> eklendiğinde sade Markdown sürümü döner. Tam metin isteyen asistanlar <code>/llms-full.txt</code> dosyasını kullanabilir.</p>
<h2>Robots ve yapılandırılmış veri</h2>
<p><code>robots.txt</code> dosyasında yönetim ve arama sayfaları kapatılırken GPTBot, ClaudeBot ve PerplexityBot gibi ajanlara izin verilir. Böylece siteniz hem klasik aramada hem de yanıt motorlarında erişilebilir olur.</p>
<p>JSON-LD ile BlogPosting, WebSite, Organization ve BreadcrumbList şemaları eklenir. Bu veriler içeriğin başlığını, tarihini, yazarını ve bölümlerini netleştirir. Şemalar sayfada gerçekten bulunan içerikle örtüşmelidir.</p>
HTML,
        ],
        [
            'type' => 'post',
            'title' => 'Teknik SEO Kontrol Listesi',
            'slug' => 'teknik-seo-kontrol-listesi',
            'category' => 'yapay-zeka-seo',
            'days_ago' => 9,
            'seo_title' => '',
            'seo_description' => 'Taranabilirlik, dizinlenebilirlik, sayfa içi optimizasyon ve Core Web Vitals için uygulanabilir teknik SEO kontrol listesi.',
            'excerpt' => 'Taranabilirlik, dizinlenebilirlik, sayfa içi optimizasyon ve Core Web Vitals için uygulanabilir teknik SEO kontrol listesi.',
            'content' => <<<'HTML'
<p>İyi SEO sihirli bir ayarla değil, temel tekniklerin düzenli uygulanmasıyla olur. Bu kontrol listesi, yayına almadan önce hızlı bir denetim yapmanızı sağlar.</p>
<p>Önce taranabilirlik ve dizinlenebilirlik gelir. Önemli sayfalar <code>robots.txt</code> tarafından engellenmemeli ve her sayfanın kendine ait bir adres yapısı olmalıdır.</p>
<h2>Taranabilirlik</h2>
<ul>
<li>Önemli sayfalar birkaç tıklamayla erişilebilmeli.</li>
<li>Yönlendirme zincirleri en fazla iki adım olmalı.</li>
<li>Site haritası yalnızca yayındaki sayfaları içermeli.</li>
</ul>
<h2>Sayfa içi</h2>
<p>Her sayfada tek bir H1 bulunmalı. Başlık etiketi 50-60 karakter aralığında konuyu başta taşımalı. Meta açıklama sayfanın ne anlattığını dürüstçe söylemeli. Bağlantı metinleri “buraya tıklayın” yerine hedef konuyu anlatmalı.</p>
<p>Yapılandırılmış veriler sayfadaki gerçek içerikle eşleşmeli. Blog yazılarında BlogPosting, iç sayfalarda BreadcrumbList şeması kullanılabilir.</p>
<h2>Performans</h2>
<p>Görsellerde boyut ve <code>alt</code> metni belirtin, reklam alanları için yer ayırın ve gereksiz betiklerden kaçının. Bu site stil ve betik dosyalarını sürüm damgasıyla sunar; böylece güncellemelerde tarayıcı önbelleği sorun çıkarmaz.</p>
HTML,
        ],
        [
            'type' => 'page',
            'title' => 'Hakkımızda',
            'slug' => 'hakkimizda',
            'category' => null,
            'days_ago' => 30,
            'seo_title' => '',
            'seo_description' => 'Tamio hakkında: PHP ile geliştirilmiş hafif içerik yönetim sistemi ve bu sitede neler bulacağınız.',
            'excerpt' => 'Tamio, PHP ile geliştirilmiş hafif bir içerik yönetim sistemidir.',
            'content' => <<<'HTML'
<p>Tamio, PHP 8 ile geliştirilmiş hafif bir içerik yönetim sistemidir. Yönetim paneli, veritabanı ve ön yüz bileşenleri tek bir küçük kod tabanında toplanır.</p>
<p>Bu sitede web geliştirme, teknik SEO ve yapay zekâ aramaları için içerik hazırlığı üzerine yazılar bulabilirsiniz. Amacımız, anlaşılır ve uygulanabilir rehberler sunmak.</p>
<h2>Bu site nasıl çalışır?</h2>
<p>İçerikler SQLite veritabanında saklanır. Ön yüz sayfaları arama motorları ve yapay zekâ asistanları için temiz yapı, yapılandırılmış veri ve <code>llms.txt</code> desteği sunar.</p>
HTML,
        ],
        [
            'type' => 'page',
            'title' => 'Gizlilik Politikası',
            'slug' => 'gizlilik-politikasi',
            'category' => null,
            'days_ago' => 30,
            'seo_title' => '',
            'seo_description' => 'Tamio gizlilik politikası: çerezler, reklamlar, Google AdSense ve kişisel verilerin işlenmesi hakkında bilgiler.',
            'excerpt' => 'Çerezler, reklamlar ve kişisel verilerin işlenmesi hakkında bilgiler.',
            'content' => <<<'HTML'
<p>Bu gizlilik politikası, bu sitede hangi verilerin toplandığını ve nasıl kullanıldığını açıklar. Sitemizi kullanarak bu politikayı kabul etmiş sayılırsınız.</p>
<h2>Çerezler ve reklamlar</h2>
<p>Bu site, içerik sunmak ve reklamları göstermek için çerezler kullanabilir. Sayfalarımızda üçüncü taraf reklam hizmeti olarak Google AdSense kullanılabilir.</p>
<p>Google, reklamları göstermek için çerezleri kullanır. Google’ın reklam çerezlerini kullanması, kullanıcıların bu siteye ve internetin diğer sitelerine yaptığı ziyaretlere dayalı reklamlar göstermesine olanak tanır. Kullanıcılar Google’ın reklam ayarları sayfasından kişiselleştirilmiş reklamları kapatabilir.</p>
<h2>Üçüncü taraf hizmetler</h2>
<p>Reklam sağlayıcıları ve analiz hizmetleri kendi gizlilik politikalarına tabidir. Bu hizmetler tarafından toplanan bilgiler ilgili sağlayıcının politikalarına göre işlenir.</p>
<h2>Veri güvenliği ve iletişim</h2>
<p>Bu site yalnızca hizmeti sunmak için gerekli verileri saklar. Yönetim paneli giriş bilgileri güvenli özetleme yöntemleriyle korunur.</p>
<p>Gizlilik politikasıyla ilgili sorularınız için iletişim sayfamızdaki adresten bize ulaşabilirsiniz.</p>
HTML,
        ],
        [
            'type' => 'page',
            'title' => 'İletişim',
            'slug' => 'iletisim',
            'category' => null,
            'days_ago' => 30,
            'seo_title' => '',
            'seo_description' => 'Tamio ile iletişime geçin: sorularınız ve iş birlikleri için e-posta adresi.',
            'excerpt' => 'Sorularınız ve iş birlikleri için bize ulaşın.',
            'content' => <<<'HTML'
<p>Sitemizle ilgili soru, öneri ve iş birliği talepleriniz için bize e-posta ile ulaşabilirsiniz.</p>
<h2>E-posta</h2>
<p>Adres: <a href="mailto:merhaba@example.com">merhaba@example.com</a></p>
<p>Yazılarınızla ilgili düzeltme taleplerinizde ilgili sayfanın bağlantısını eklemeniz süreci hızlandırır. Genellikle 2 iş günü içinde yanıt veririz.</p>
HTML,
        ],
    ],
];
