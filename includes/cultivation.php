<?php
declare(strict_types=1);
/**
 * Growing guide: sourced data for the six cultivated species and the "which one suits me" picker (yetistirme.php).
 * SAFETY: compiled from the publications in CULT_SOURCES, not reviewed by a mycologist. Edibility is never stated here: it comes from the catalogue.
 * Every temperature, humidity, duration and amount names the sources it was read from. A value without a source is left out.
 */

/** key => [title, URL]. All were opened and read on 2026-12-25. */
const CULT_SOURCES = [
    'ifas'     => ['UF/IFAS Extension, D.I.Y. FunGuide: Grow Your Own Oyster Mushrooms at Home (SL448)', 'https://edis.ifas.ufl.edu/publication/SS662'],
    'ifas2'    => ['UF/IFAS Extension, Isolation of Mother Cultures and Preparation of Spawn for Oyster Mushroom Cultivation (SS663)', 'https://edis.ifas.ufl.edu/publication/SS663'],
    'attra'    => ['NCAT/ATTRA, Mushroom Cultivation', 'https://www.ncat.org/publication/mushroom-cultivation/'],
    'cornell'  => ['Cornell Small Farms, Seven Stages of Cultivation', 'https://smallfarms.cornell.edu/guide/seven-stages-of-cultivation-4-7/'],
    'cornell2' => ["Cornell Small Farms, Lion's Mane (kütük denemesi, 2015)", 'https://smallfarms.cornell.edu/2015/04/lions-mane/'],
    'msu'      => ['Mississippi State University Extension, M2492 (kütükte şitake)', 'https://extension.msstate.edu/sites/default/files/document/2025-12/M2492_web.pdf'],
    'uvm'      => ['University of Vermont ve Cornell, kütükte şitake üretim rehberi', 'https://www.uvm.edu/d10-files/documents/2025-02/ShiitakeGuide-1.pdf'],
    'psu'      => ['Penn State Extension, Basic Procedures for Agaricus Mushroom Growing', 'https://extension.psu.edu/basic-procedures-for-agaricus-mushroom-growing'],
    'psu2'     => ['Penn State, Specialty Mushrooms: Production Technology', 'https://plantpath.psu.edu/about/facilities/mushroom/resources/specialty-mushrooms/production-technology'],
    'ankara'   => ['Ankara Üniversitesi Açık Ders Malzemeleri, yenilebilir mantarlar', 'https://acikders.ankara.edu.tr/mod/resource/view.php?id=5052'],
    'ajom'     => ['Rezaeian ve ark. 2022, Asian Journal of Mycology 5(1): 31-39 (kavak mantarı)', 'https://doi.org/10.5943/ajom/5/1/3'],
    'kit_lm'   => ['Mycoboutique, aslan yelesi kiti yönergesi (satıcı belgesi)', 'https://cdn.shopify.com/s/files/1/0441/9826/4992/files/Lion_s_mane_en_170110.pdf'],
    'kit_pop'  => ['Mycoboutique, kavak mantarı kiti yönergesi (satıcı belgesi)', 'https://cdn.shopify.com/s/files/1/0441/9826/4992/files/en_Poplar_Pholiota_-_Pioppino_cultivation.pdf'],
    'nchfp'    => ['University of Georgia / NCHFP, Using Pressure Canners', 'https://nchfp.uga.edu/publications/uga-publications/using-pressure-canners'],
    'morel'    => ['Lee, Swinton ve Bonito 2024, Plants People Planet (kuzugöbeği tarla denemeleri)', 'https://doi.org/10.1002/ppp3.10514'],
    'truf'     => ['Denli ve ark. 2024, Ormancılık Araştırma Dergisi 11(2): 160-170 (trüf aşılı meşeler)', 'https://doi.org/10.17568/ogmoad.1514661'],
];

const CULT_LEVELS = [
    1 => ['Hazır kit', 'Misel, malzemeyi önceden sarmıştır. Sen yalnızca nemi, ışığı ve havayı sağlarsın.'],
    2 => ['Hazır misel ile kendi malzemen', 'Tohumluk miseli satın alır; saman, talaş, kompost ya da kütüğe sen aşılarsın.'],
    3 => ['Kendi miselini üretmek', 'Besiyerinde kültür büyütür ve tahıla aktarırsın. Steril çalışma ve basınçlı kap gerekir.'],
];

const CULT_SKIP = 'bilmiyorum';

/** The questions, in the order they are asked: id => [question, help, options (value => label)]. Same shape as KEY_QUESTIONS. */
const CULT_QUESTIONS = [
    'sicaklik' => ['Mantarın çıkacağı yer kaç derece?', 'Meyve verme dönemindeki sıcaklığı düşün. Termometren yoksa "Bilmiyorum" de.',
        ['cok-serin' => "10 °C'nin altı", 'serin' => '10-15 °C', 'ilik' => '15-20 °C', 'oda' => '20-25 °C', 'sicak' => "25 °C'nin üstü"]],
    'yer'      => ['Nerede yetiştireceksin?', 'Kapalı alanda havalandırma gerekir; mantarlar bol spor bırakır.',
        ['ev' => 'Evin içi', 'bodrum' => 'Bodrum, kiler ya da garaj', 'bahce' => 'Bahçede gölge bir yer']],
    'malzeme'  => ['Hangi malzemeyle başlamak istersin?', 'Karar vermediysen "Bilmiyorum" de.',
        ['kit' => 'Hazır kit', 'saman' => 'Saman', 'talas' => 'Sert ağaç talaşı', 'kutuk' => 'Yeni kesilmiş sert ağaç kütüğü', 'kompost' => 'Hazır mantar kompostu']],
    'deneyim'  => ['Ne kadar deneyimin var?', 'Steril çalışma isteyen yöntemler ilk deneme için uygun değildir.',
        ['ilk' => 'İlk denemem', 'biraz' => 'Birkaç kez yetiştirdim', 'deneyimli' => 'Steril çalışmayı biliyorum']],
    'sure'     => ['İlk hasat için ne kadar beklersin?', 'Kütükte yetiştirme bir yıldan uzun sürebilir.',
        ['ay' => 'En çok bir ay', 'mevsim' => 'Birkaç ay', 'yil' => 'Bir yıl ya da daha uzun']],
];

/** Lower and upper °C of each temperature answer. */
const CULT_TEMPS = ['cok-serin' => [-50, 10], 'serin' => [10, 15], 'ilik' => [15, 20], 'oda' => [20, 25], 'sicak' => [25, 60]];

/**
 * slug => species. 'spawn' and conditions: [text, source keys]. A species has several methods because place, material, experience,
 * duration and temperature depend on each other. Per method: 'fruit' [min °C, max °C, sources]; 'wait' is the longest-stage class
 * (a 'sure' answer) or null when no source gives the time; 'pressure' puts the pressure vessel warning before the steps.
 * 'needs' (experience) and 'place' are our own judgement of the described method, not a quoted value.
 */
const CULT_SPECIES = [
    'istiridye' => [
        'sci' => 'Pleurotus ostreatus', 'name' => 'İstiridye mantarı', 'difficulty' => 'Kolay',
        'intro' => 'Başlangıç için en uygun tür. Saman gibi kolay bulunan malzemede yetişir ve tam sterilizasyon istemez; pastörizasyon yeter.', 'intro_src' => ['attra', 'ifas'],
        'spawn' => ['24-25 °C, karanlık, %80-90 nem', ['ifas']],
        'humidity' => ['Yaklaşık %90', ['ifas']],
        'light' => ['Gece-gündüz düzeninde soğuk ışık', ['ifas']],
        'air' => ["Bol temiz hava. Karbondioksit 800 ppm'in altında kalmalı.", ['ifas', 'cornell']],
        'methods' => [
            ['title' => 'Hazır kit', 'level' => 1, 'place' => ['ev', 'bodrum'], 'material' => 'kit', 'needs' => 'ilk', 'wait' => null,
                'fruit' => [13, 20, ['attra', 'ifas']], 'time' => ['Kaynaklarda süre yok; kitin yönergesine bak.', []], 'pressure' => false,
                'steps' => [
                    ['Kiti güvenilir bir satıcıdan al. Malzeme önceden sarılmıştır; doğrudan meyve verme koşullarına koyulur.', ['ifas']],
                    ['Yaklaşık 20 °C sıcaklık, %90 nem, ışık ve temiz hava sağla.', ['ifas']],
                    ['Kümeleri şapkalar tam düzleşmeden, çevirerek ya da bıçakla keserek topla.', ['ifas', 'attra']],
                ]],
            ['title' => 'Saman torbası', 'level' => 2, 'place' => ['ev', 'bodrum'], 'material' => 'saman', 'needs' => 'ilk', 'wait' => 'ay',
                'fruit' => [13, 20, ['attra', 'ifas']], 'time' => ['Sarma 2-3 hafta; ilk hasat aşılamadan yaklaşık 3-4 hafta sonra', ['ifas', 'psu2']], 'pressure' => false,
                'steps' => [
                    ['Samanı 10-13 cm boyunda kes ve bir gece suda beklet.', ['ifas']],
                    ['Suyunu süz, 74 °C su banyosunda 1-2 saat pastörize et. Kaynar su yakar: kabı tek başına kaldırma, çocukları uzak tut.', ['ifas']],
                    ['Bir saat süzülmesini bekle ve oda sıcaklığına soğut. Bundan sonra eller, masa ve aletler temiz olmalı.', ['ifas']],
                    ['Satın aldığın miseli ağırlığın %5-10 oranında karıştır.', ['ifas', 'attra']],
                    ['25-30 × 50-60 cm torbaya boşluk kalmayacak biçimde sıkıca doldur, ağzını bağla ve 10-15 küçük kesik at.', ['ifas']],
                    ['24-25 °C, karanlık ve nemli yerde torba tümüyle beyazlayana dek 2-3 hafta beklet.', ['ifas']],
                    ['Yaklaşık 20 °C, ışıklı, havadar ve %90 nemli yere al. Mantarlar kesiklerden çıkar.', ['ifas']],
                    ['İlk hasattan sonra 2-4 dalga daha gelebilir.', ['ifas']],
                ]],
            ['title' => 'Kendi miselin ile saman torbası', 'level' => 3, 'place' => ['ev', 'bodrum'], 'material' => 'saman', 'needs' => 'deneyimli', 'wait' => 'mevsim',
                'fruit' => [13, 20, ['attra', 'ifas']], 'time' => ['Tahılın sarılması yaklaşık 10-20 gün; ardından saman torbasının süresi eklenir', ['ifas2', 'ifas']], 'pressure' => true,
                'steps' => [
                    ['Saf kültürü güvenilir bir satıcıdan al. Doğadan topladığın mantardan kültür başlatma: yanlış türü çoğaltabilirsin.', []],
                    ['Agarlı besiyerini 15 psi basınçta 30 dakika sterilize et. Yaklaşık 50 °C\'ye inince steril kaplara dök.', ['ifas2']],
                    ['Kültürü hava akımı olmayan temiz bir kutuda ya da laminer kabinde aktar. Alkol ve açık alevi birbirinden uzak tut.', ['ifas2']],
                    ['Islatılmış tahılı, hava alabilen kapaklı kavanozda 15 psi basınçta 30 dakika sterilize et ve soğut.', ['ifas2']],
                    ['Besiyerinden küçük küpleri tahıla aktar; 23 °C\'de, karanlıkta tümüyle sarılana dek beklet.', ['ifas2']],
                    ['Yeşil, siyah ya da başka renkte leke görülen kavanozu açmadan at. Sağlam miseli 4 °C\'de sakla.', ['ifas2']],
                    ['Bu miseli "Saman torbası" adımlarında kullan.', ['ifas']],
                ]],
        ],
        'problems' => [['Uzun ince sap, küçük şapka', 'Hava değişimi yetersiz. Havalandırmayı artır, nemi koru.', ['attra']]],
    ],
    'kultur-mantari' => [
        'sci' => 'Agaricus bisporus', 'name' => 'Kültür mantarı', 'difficulty' => 'Orta',
        'intro' => 'Kompostta yetişir ve üstüne örtü toprağı ister. Kompostu evde hazırlamak zordur; hazır ve pastörize edilmiş kompost al.', 'intro_src' => ['psu'],
        'spawn' => ["Kompost 24-25 °C. 27 °C'nin üstü miseli zayıflatabilir.", ['psu']],
        'humidity' => ['%70-90', ['ankara']],
        'light' => ['Işığa ihtiyacı yok; ışık kaliteyi bozar.', ['ankara']],
        'air' => ['Mantarlar görününce temiz hava ihtiyacı artar ve hasatta en yükseğe çıkar.', ['ankara']],
        'methods' => [
            ['title' => 'Hazır kompost', 'level' => 2, 'place' => ['ev', 'bodrum'], 'material' => 'kompost', 'needs' => 'biraz', 'wait' => 'mevsim',
                'fruit' => [16, 19, ['psu']], 'time' => ['Sarma 14-21 gün, örtüden sonra 15-21 gün; toplam 4-6 hafta (hesaplanmış toplam)', ['psu']], 'pressure' => false,
                'steps' => [
                    ['Pastörize edilmiş hazır kompost ve misel al. Miseli komposta eşit dağıt.', ['psu']],
                    ['Kompostu 24-25 °C\'de ve nemli tut. 14-21 günde beyaz bir ağ gibi sarılır.', ['psu']],
                    ['Üstünü kireçle pH değeri 7,5\'e getirilmiş torfla eşit kalınlıkta ört.', ['psu']],
                    ['Örtüyü azar azar sula. Misel örtüye çıkınca havayı 16-19 °C\'ye indir ve havalandır.', ['psu']],
                    ['Hasat örtüden 15-21 gün sonra başlar ve 7-10 günlük dalgalarla sürer.', ['psu']],
                ]],
        ],
        'problems' => [['İnce uzun sap, erken açılan küçük şapka', 'Karbondioksit birikmiştir. Temiz hava ver.', ['ankara']]],
    ],
    'sitake' => [
        'sci' => 'Lentinula edodes', 'name' => 'Şitake', 'difficulty' => 'Kütükte kolay ama yavaş',
        'intro' => 'Sert ağaç kütüğünde az emekle, uzun sürede yetişir. Talaş bloğu daha hızlıdır ama sterilizasyon ister.', 'intro_src' => ['attra'],
        'spawn' => ['18-21 °C', ['attra']],
        'humidity' => ['%85-95', ['attra']],
        'light' => ['Hafif ışık; bahçede yaklaşık %60 gölge', ['attra', 'msu']],
        'air' => ['Temiz hava; doğrudan esinti değil', ['attra']],
        'methods' => [
            ['title' => 'Kütük', 'level' => 2, 'place' => ['bahce'], 'material' => 'kutuk', 'needs' => 'ilk', 'wait' => 'yil',
                'fruit' => [10, 27, ['attra']], 'time' => ['Sarma 9-18 ay; verim 2-3 yıl sürer', ['msu']], 'pressure' => false,
                'steps' => [
                    ['Suşu mevsimine göre seç: serin suşlar 10-18 °C\'de, sıcak suşlar 21-27 °C\'de meyve verir. Emin değilsen geniş aralıklı suş al.', ['attra', 'msu']],
                    ['Ağaç uykudayken kesilmiş, kabuğu sağlam meşe, kayın ya da gürgen kütüğü bul: 10-15 cm çap, 60-90 cm boy. Kuru odun ve çürük kütük olmaz.', ['msu']],
                    ['Satın aldığın dübel ya da talaş misele uygun matkap ucuyla yaklaşık 40 delik aç. Delikler sırada 15 cm, sıralar arası 5 cm olsun. Gözlük ve kulaklık tak.', ['msu']],
                    ['Miseli deliğe yerleştir ve üstünü eritilmiş gıda mumuyla kapat. Sıcak mum yakar ve tutuşabilir; başından ayrılma.', ['msu']],
                    ['Kütüğü %60 gölgede, su kaynağına yakın, toprağa değmeden istifle. Kurak aylarda sula.', ['msu']],
                    ['9-18 ay sonra uçlar beyazlaşır. Kütüğü 12-24 saat soğuk suda beklet; mantar yaklaşık 10 gün sonra çıkar.', ['msu']],
                    ['Şapka %75 açıldığında kes. Sonraki ıslatmadan önce kütüğü 8-10 hafta dinlendir.', ['msu']],
                    ['Kütükte başka mantarlar da çıkabilir. Bunları şitake sayma ve toplama.', ['msu', 'uvm']],
                ]],
            ['title' => 'Steril talaş bloğu', 'level' => 2, 'place' => ['ev', 'bodrum'], 'material' => 'talas', 'needs' => 'deneyimli', 'wait' => 'mevsim',
                'fruit' => [15, 21, ['attra']], 'time' => ['Talaşta sarma ve kahverengileşme 6-12 hafta', ['cornell']], 'pressure' => true,
                'steps' => [
                    ['Sert ağaç talaşını %10-40 kepek ya da tahılla karıştır ve nemi %60\'a getir.', ['psu2']],
                    ['Isıya dayanıklı filtreli torbaya doldurup sterilize et. Kaynaktaki 121 °C ve 2 saat, büyük işletme otoklavı içindir.', ['psu2']],
                    ['Soğuyunca temiz ortamda %2-5 misel ekle.', ['attra']],
                    ['Yaklaşık 18-21 °C\'de beklet. Bloğu sarsma: darbe erken mantar çıkarır.', ['attra', 'cornell']],
                    ['Yüzey kahverengileşince torbayı çıkar; 15-21 °C, nemli ve havadar yere al.', ['psu2', 'attra']],
                ]],
        ],
        'problems' => [['Çatlak şapka', 'Hava çok kuru. Nemi artır.', ['attra']]],
    ],
    'aslan-yelesi' => [
        'sci' => 'Hericium erinaceus', 'name' => 'Aslan yelesi', 'difficulty' => 'Kitle kolay, blokta zor',
        'intro' => 'Şapkası yoktur; sarkan dişlerden oluşan beyaz bir top yapar. En iyi sonuç kapalı alanda, zenginleştirilmiş sert ağaç talaşında alınır.', 'intro_src' => ['attra'],
        'spawn' => ["Yaklaşık 21 °C; 27 °C'yi geçmemeli", ['cornell']],
        'humidity' => ['%85-95', ['attra', 'kit_lm']],
        'light' => ['Hafif ortam ışığı; doğrudan güneş değil', ['kit_lm']],
        'air' => ["Temiz hava. Karbondioksit 1.000 ppm'in altında kalmalı.", ['cornell']],
        'methods' => [
            ['title' => 'Hazır kit', 'level' => 1, 'place' => ['ev', 'bodrum'], 'material' => 'kit', 'needs' => 'ilk', 'wait' => null,
                'fruit' => [16, 21, ['kit_lm']], 'time' => ['Kaynaklarda süre yok; kitin yönergesine bak.', []], 'pressure' => false,
                'steps' => [
                    ['Bloğu beyaz miselle kaplanana dek oda sıcaklığında tut.', ['kit_lm']],
                    ['Torbanın ortasına X biçiminde bir kesik at; malzemenin kendisini kesme.', ['kit_lm']],
                    ['Bloğu ıslak perlit bulunan geniş bir kaba koy. Blok suya değmesin.', ['kit_lm']],
                    ['Yumruk büyüklüğüne gelince topla. Üç dalgaya kadar ürün verebilir.', ['kit_lm']],
                ]],
            ['title' => 'Steril talaş bloğu', 'level' => 2, 'place' => ['ev', 'bodrum'], 'material' => 'talas', 'needs' => 'deneyimli', 'wait' => 'mevsim',
                'fruit' => [16, 20, ['attra']], 'time' => ['Talaşta sarma yaklaşık 21 gün; hasada kadar geçen süre kaynakta yok', ['cornell']], 'pressure' => true,
                'steps' => [
                    ['Sert ağaç talaşını kepekle zenginleştir, torbala ve sterilize et.', ['cornell']],
                    ['Soğuyunca temiz ortamda %2-5 misel ekle.', ['attra']],
                    ['Yaklaşık 21 °C\'de 21 gün beklet. Torbanın içi odadan sıcak olur; torbaları bitişik dizme.', ['cornell']],
                    ['Torbanın yanlarına küçük V ya da X kesikleri at. Üstten çıkarma: su birikir ve hastalık yapar.', ['cornell']],
                    ['16-20 °C, nemli ve havadar yere al.', ['attra']],
                ]],
            ['title' => 'Kütük kulesi', 'level' => 2, 'place' => ['bahce'], 'material' => 'kutuk', 'needs' => 'biraz', 'wait' => 'yil',
                'fruit' => [16, 20, ['attra']], 'time' => ['İlk ürün yaklaşık 2 yıl sonra; en yüksek verim 3. ve 4. yılda', ['cornell2']], 'pressure' => false,
                'steps' => [
                    ['Yeni kesilmiş kayın kütüklerini üst üste dizilecek dilimlere ayır ve aralarına talaş misel koy.', ['cornell2']],
                    ['Gölgede, nemini koruyarak beklet. Denemede kulelerin bir bölümü bazı yıllar hiç ürün vermedi.', ['cornell2']],
                    ['Denemedeki dört suştan yalnızca biri Hericium erinaceus, ötekiler yakın akrabasıydı. Verim beklentini buna göre düşük tut.', ['cornell2']],
                ]],
        ],
        'problems' => [
            ['Tüylü, biçimsiz gövde', 'Hava değişimi yetersiz. Havalandırmayı artır.', ['attra']],
            ['Diş yapmayan yumru', 'Hava çok kuru. Nemi artır.', ['attra']],
        ],
    ],
    'kavak-mantari' => [
        'sci' => 'Cyclocybe aegerita', 'name' => 'Kavak mantarı', 'difficulty' => 'Kitle kolay, torbada zor',
        'intro' => 'Kahverengi şapkalı ve halkalıdır; bu yüzden ölümcül Galerina türleriyle karışabilir. Yalnızca güvenilir satıcıdan alınan kit ya da miselle, kapalı alanda yetiştir.', 'intro_src' => [],
        'spawn' => ['23-25 °C', ['ajom']],
        'humidity' => ['%80-90', ['ajom', 'kit_pop']],
        'light' => ['Dolaylı ortam ışığı; doğrudan güneş değil', ['kit_pop']],
        'air' => ['Temiz hava; esintiden koru', ['kit_pop']],
        'methods' => [
            ['title' => 'Hazır kit', 'level' => 1, 'place' => ['ev', 'bodrum'], 'material' => 'kit', 'needs' => 'ilk', 'wait' => null,
                'fruit' => [16, 18, ['kit_pop']], 'time' => ['Kaynaklarda süre yok; kitin yönergesine bak.', []], 'pressure' => false,
                'steps' => [
                    ['Kiti, dibinde 2 cm ıslak perlit bulunan bir kaba koy.', ['kit_pop']],
                    ['16-18 °C sıcaklık, %85-90 nem ve dolaylı ışık sağla.', ['kit_pop']],
                    ['Üç dalgaya kadar ürün verebilir.', ['kit_pop']],
                ]],
            ['title' => 'Steril saman torbası', 'level' => 2, 'place' => ['ev', 'bodrum'], 'material' => 'saman', 'needs' => 'deneyimli', 'wait' => 'mevsim',
                'fruit' => [16, 20, ['ajom']], 'time' => ['Sarma 9-14 gün; hasat dönemi iki buçuk ay', ['ajom']], 'pressure' => true,
                'steps' => [
                    ['Denemede en iyi sonuç %78 buğday samanı ve %20 buğday kepeğiyle alındı.', ['ajom']],
                    ['Torbaları sterilize et. Denemede otoklavda 121 °C, 15 psi ve 120 dakika kullanıldı.', ['ajom']],
                    ['Soğuyunca temiz ortamda kuru ağırlığın %5\'i kadar tahıl misel ekle.', ['ajom']],
                    ['23-25 °C\'de 9-14 gün beklet.', ['ajom']],
                    ['16-20 °C, %80-85 nem ve ışık olan yere al.', ['ajom']],
                ]],
        ],
        'problems' => [['Uzun ince mantarlar', 'Hava değişimi yetersiz. Havalandırmayı artır.', ['kit_pop']]],
    ],
    'enoki' => [
        'sci' => 'Flammulina filiformis', 'name' => 'Enoki', 'difficulty' => 'Zor',
        'intro' => 'Soğuk ister. Marketteki uzun beyaz biçimi soğukta, şişe ağzına takılan yakayla elde edilir. Kaynaklar türü eski adıyla, Flammulina velutipes olarak anar.', 'intro_src' => ['psu2'],
        'spawn' => ['18-20 °C', ['psu2']],
        'humidity' => ['%85-95 (türe özel değil, genel değer)', ['attra']],
        'light' => ['Hafif ışık (türe özel değil, genel değer)', ['attra']],
        'air' => ['Temiz hava (türe özel değil, genel değer)', ['attra']],
        'methods' => [
            ['title' => 'Steril talaş şişesi', 'level' => 2, 'place' => ['bodrum'], 'material' => 'talas', 'needs' => 'deneyimli', 'wait' => 'mevsim',
                'fruit' => [7, 15, ['attra']], 'time' => ['Sarma 20-25 gün, soğukta uyarma 10-14 gün; ardından hasada kadar büyüme', ['psu2']], 'pressure' => true,
                'steps' => [
                    ['Talaş ve pirinç kepeğini 4:1 oranında karıştır, ısıya dayanıklı şişeye doldur.', ['psu2']],
                    ['Sterilize et. İşletmelerde 95 °C\'de 4 saat, ardından 120 °C\'de 1 saat uygulanır.', ['psu2']],
                    ['Aşıla ve 18-20 °C\'de 20-25 gün beklet.', ['psu2']],
                    ['Yüzeydeki eski misel katmanını al ve sıcaklığı 10-14 gün 10-12 °C\'ye indir.', ['psu2']],
                    ['İşletmeler kaliteyi artırmak için hasada kadar 3-8 °C\'de tutar. Mantar şişe ağzını geçince yaka takılır.', ['psu2']],
                    ['13-14 cm olunca yakayı çıkar ve demeti bütün olarak topla.', ['psu2']],
                ]],
        ],
        'problems' => [['Mantar çıkmıyor', "Yer fazla sıcak olabilir. Enoki 7-15 °C'de meyve verir.", ['attra']]],
    ],
];

/** Problems shared by every species: [symptom, what to do, source keys]. */
const CULT_PROBLEMS = [
    ['Yeşil, mavi, siyah ya da sarı leke', 'Küf ya da bakteri bulaşmıştır. Torbayı kapalı alanda açma; ağzı kapalı olarak at.', ['ifas']],
    ['Şapkada sarı ya da kaygan leke', 'Ortam fazla ıslaktır. Mantarın üstüne su püskürtme, havalandırmayı artır.', ['attra']],
];

/** GET -> only known questions with known values. */
function cult_answers(array $get): array
{
    $answers = [];
    foreach (CULT_QUESTIONS as $id => [, , $options]) {
        $v = $get[$id] ?? null;
        if (is_string($v) && ($v === CULT_SKIP || isset($options[$v]))) {
            $answers[$id] = $v;
        }
    }
    return $answers;
}

/** Why one growing method does not fit the answers: question id => reason. Empty = it fits. Expects cult_answers() output. */
function cult_method_misses(array $method, array $answers): array
{
    $answers = array_filter($answers, static fn(string $v): bool => $v !== CULT_SKIP);
    $label = static fn(string $q, string $v): string => CULT_QUESTIONS[$q][2][$v];
    // Options are listed from least to most, so their order is their rank.
    $rank = static fn(string $q, string $v): int => (int)array_search($v, array_keys(CULT_QUESTIONS[$q][2]), true);
    $miss = [];
    if (isset($answers['sicaklik'])) {
        [$lo, $hi] = CULT_TEMPS[$answers['sicaklik']];
        [$min, $max] = $method['fruit'];
        // Strict: ranges that only touch at one degree do not count as a match.
        if (max($lo, $min) >= min($hi, $max)) {
            $miss['sicaklik'] = "Meyve vermek için $min-$max °C ister.";
        }
    }
    if (isset($answers['yer']) && !in_array($answers['yer'], $method['place'], true)) {
        $miss['yer'] = 'Uygun yer: ' . implode(' / ', array_map(static fn(string $p): string => $label('yer', $p), $method['place'])) . '.';
    }
    if (isset($answers['malzeme']) && $answers['malzeme'] !== $method['material']) {
        $miss['malzeme'] = 'Malzemesi: ' . $label('malzeme', $method['material']) . '.';
    }
    if (isset($answers['deneyim']) && $rank('deneyim', $answers['deneyim']) < $rank('deneyim', $method['needs'])) {
        $miss['deneyim'] = $method['needs'] === 'deneyimli' ? 'Steril çalışma deneyimi ister.' : 'Önce daha kolay bir yöntemle deneyim kazan.';
    }
    if (isset($answers['sure']) && $method['wait'] !== null && $rank('sure', $answers['sure']) < $rank('sure', $method['wait'])) {
        $miss['sure'] = 'Daha uzun sürer: ' . $method['time'][0] . '.';
    }
    return $miss;
}

/**
 * Split the species by the answers: ['fit' => slug => matching methods, 'unfit' => slug => ['method' => closest, 'reasons' => [...]]].
 * One single method must satisfy every answer; a log and a short wait must not be mixed from two methods.
 */
function cult_match(array $answers): array
{
    $out = ['fit' => [], 'unfit' => []];
    foreach (CULT_SPECIES as $slug => $s) {
        $closest = null;
        foreach ($s['methods'] as $m) {
            $miss = cult_method_misses($m, $answers);
            if (!$miss) {
                $out['fit'][$slug][] = $m;
            } elseif ($closest === null || count($miss) < count($closest['reasons'])) {
                $closest = ['method' => $m, 'reasons' => $miss];
            }
        }
        if (!isset($out['fit'][$slug])) {
            $out['unfit'][$slug] = $closest;
        }
    }
    return $out;
}

/** Lowest and highest fruiting °C over all methods of a species. */
function cult_fruit_range(array $species): array
{
    $f = array_column($species['methods'], 'fruit');
    return [min(array_column($f, 0)), max(array_column($f, 1))];
}

/** Source keys used anywhere in $data, in the order of CULT_SOURCES. */
function cult_sources_in(array $data): array
{
    $used = [];
    array_walk_recursive($data, static function ($v) use (&$used): void {
        if (is_string($v) && isset(CULT_SOURCES[$v])) {
            $used[$v] = true;
        }
    });
    return array_keys(array_intersect_key(CULT_SOURCES, $used));
}

/** "[1] [3]" links to the source list below (escaped HTML). $order = cult_sources_in() of the page. */
function cult_cite(array $keys, array $order): string
{
    $out = '';
    foreach ($keys as $k) {
        $n = (int)array_search($k, $order, true) + 1;
        $out .= ' <a class="cite" href="#kaynak-' . $n . '"><span class="sr-only">Kaynak </span>[' . $n . ']</a>';
    }
    return $out;
}

/** Numbered source list with the "not reviewed" note (escaped HTML). */
function cult_source_list(array $order): string
{
    $li = '';
    foreach ($order as $i => $k) {
        [$title, $url] = CULT_SOURCES[$k];
        $li .= '<li id="kaynak-' . ($i + 1) . '"><a href="' . e($url) . '" rel="noopener">' . e($title) . '</a></li>';
    }
    return '<section class="section" aria-labelledby="src-h"><h2 id="src-h">Kaynaklar</h2>'
        . '<p>Değerler bu yayınlardan derlendi ve uzman incelemesinden geçmedi. Suşa göre değişebilir; miselin satıcısı farklı değer veriyorsa ona uy.</p>'
        . '<ol class="cult-sources">' . $li . '</ol></section>';
}
