-- Mantar Platformu seed data. Import AFTER schema.sql, once, into an empty database.
--   mysql -u root mantar_db < database/seed.sql
--
-- SAFETY: edibility and lookalike data below is written from general field-guide
-- knowledge and MUST be reviewed by a mycologist before production use.
-- Taxa 18-22 (cultivated species) are labelled edible by decision of the site owner (2026-12-25), not by an expert;
-- sources are listed in migrations/20261225_cultivated_taxa.sql.
-- gbif_usage_key is NULL on purpose; fill it via the GBIF match tool (Phase 3).
-- Demo observations carry recorded_by = 'DEMO'; remove before going live:
--   DELETE FROM observations WHERE recorded_by = 'DEMO';
-- Seed accounts use bcrypt hashes. Change every seed password on first login.

SET NAMES utf8mb4;

INSERT INTO users (id, username, email, password_hash, role) VALUES
(1, 'admin',      'admin@mantar.local',      '$2y$10$ZgSN99Z4SHLRqfyG0Ug/wey7TO66FpklZKzlG7S548AdRRrpakAGC', 'admin'),
(2, 'mycologist', 'mycologist@mantar.local', '$2y$10$5YMCFqyTvKOIzqmvzISEmO0TkPeg4Zh/OOJpX6YyPPtb2vCxiLjKi', 'mycologist'),
(3, 'demo_user',  'demo_user@mantar.local',  '$2y$10$nKacTvXJiV3v8gOde0A4Aew9Nd/4vcI1DA/af1RQYnmAAlln.QP0W', 'user');

INSERT INTO taxa (id, scientific_name, common_name_tr, family, edibility, cap_features, gill_pore_features, stipe_volva_features, spore_print_color, description) VALUES
(1, 'Amanita caesarea', 'Sultan mantarı', 'Amanitaceae', 'edible',
 'Parlak turuncu-kırmızı, olgunken kenarı çizgili şapka; genelde pürüzsüz, beyaz örtü kalıntısı yok ya da az.',
 'Lameller sarı, serbest.',
 'Sap sarı, sarı halkalı; dipte beyaz, torba biçimli, kalın volva.',
 'Beyaz',
 'Meşe ve kestane ormanlarında yaz-sonbaharda çıkar. Ölümcül Amanita phalloides ile karıştırılmamalıdır: lamel ve sap rengi ayırt edicidir. Yumurta evresindeki genç örnekler tehlikeli benzerlerle en kolay karışan evredir.'),
(2, 'Amanita phalloides', 'Ölüm şapkası', 'Amanitaceae', 'deadly',
 'Zeytin yeşili ile sarımsı arası, ortası koyu, lifli şapka; genelde yüzeyi pürüzsüz.',
 'Lameller beyaz, serbest.',
 'Beyaz sap, sarkık beyaz halka; dipte torba biçimli beyaz volva.',
 'Beyaz',
 'Amatoksin içerir; karaciğer ve böbrek yetmezliğine yol açar. Pişirme, kurutma ya da dondurma toksini yok etmez. Belirtiler 6-24 saat gecikmeli başlar. Ölümcül zehirlenmelerin başlıca nedenidir.'),
(3, 'Amanita muscaria', 'Sinek mantarı', 'Amanitaceae', 'poisonous',
 'Kırmızı (nadiren turuncu) şapka, üzerinde beyaz siğil benzeri örtü kalıntıları.',
 'Lameller beyaz, serbest.',
 'Beyaz sap, halkalı; dipte şişkin soğan biçimli taban, volva halkaları.',
 'Beyaz',
 'İbotenik asit ve muskimol içerir; sinir sistemi etkileri, mide bulantısı ve bilinç bulanıklığı yapar. Yenmez.'),
(4, 'Boletus edulis', 'Porçini', 'Boletaceae', 'edible',
 'Kahverengi, yastık biçimli, pürüzsüz ve hafif nemli şapka.',
 'Altta lamel yok, gözenek var; gözenekler gençken beyaz, yaşlanınca sarı-yeşilimsi. Kesilince renk değiştirmez.',
 'Dolgun, fıçı biçimli sap; üstte beyaz ağsı desen.',
 'Zeytin kahverengi',
 'Kayın, meşe ve kestane ormanlarında yaz-sonbaharda çıkar. Acı tatlı Tylopilus felleus ile karışabilir; ısırmadan tadına bakmak yerine gözenek ve sap deseni kontrol edilmelidir.'),
(5, 'Cantharellus cibarius', 'Horoz mantarı', 'Cantharellaceae', 'edible',
 'Yumurta sarısı-turuncu, huni biçimli, dalgalı kenarlı şapka.',
 'Gerçek lamel yok; sapa inen, çatallı, künt kıvrımlar.',
 'Şapkayla aynı renkte, dolgun sap; kayısı kokusu.',
 'Soluk krem',
 'Yaz-sonbaharda ormanda toprakta büyür. Odun üzerinde kümeler halinde çıkan Omphalotus olearius ile karıştırılabilir.'),
(6, 'Omphalotus olearius', NULL, 'Omphalotaceae', 'poisonous',
 'Turuncu, huni biçimli şapka.',
 'Gerçek, ince, sapa inen lameller.',
 'Sap tabanda birleşen, ağaç dibi ya da kütük üzerinde kümeler halinde.',
 'Beyaz-krem',
 'Mide-bağırsak zehirlenmesine yol açar. Horoz mantarına benzer ama odun üzerinde kümeli büyür ve gerçek lamelleri vardır.'),
(7, 'Agaricus campestris', 'Çayır mantarı', 'Agaricaceae', 'edible',
 'Beyaz, düz ya da hafif pullu şapka.',
 'Lameller gençken pembe, olgunken çikolata kahvesi.',
 'Kısa beyaz sap, basit halka; volva yok.',
 'Koyu çikolata kahvesi',
 'Gübreli çayır ve meralarda çıkar. Beyaz Amanita türleriyle karışması ölümcüldür: Agaricus lamelleri hiçbir zaman beyaz kalmaz.'),
(8, 'Agaricus xanthodermus', NULL, 'Agaricaceae', 'poisonous',
 'Beyaz, kareye yakın kubbeli şapka; sıkılınca sararır.',
 'Lameller gençken soluk pembe, olgunken kahverengi.',
 'Sap tabanı kesilince ya da sıkılınca kromsarı lekelenir; fenol (mürekkep) kokusu.',
 'Koyu kahverengi',
 'Mide-bağırsak rahatsızlığına yol açar. Sap tabanındaki sarı leke ve kimyasal koku ayırt edicidir.'),
(9, 'Lactarius deliciosus', 'Kanlıca mantarı', 'Russulaceae', 'edible',
 'Turuncu, eş merkezli halkalı, huni biçimli şapka; yaşlanınca yeşilimsi lekelenir.',
 'Lameller turuncu, sapa hafif iner; kesilince turuncu-havuç rengi süt akar.',
 'Kısa, içi boşalan, turuncu sap; üzerinde çukurcuklar.',
 'Soluk krem',
 'Çam ormanlarında sonbaharda çıkar. Turuncu süt akıtması en önemli ayırt edici özelliğidir.'),
(10, 'Pleurotus ostreatus', 'İstiridye mantarı', 'Pleurotaceae', 'edible',
 'Gri-kahve, istiridye ya da yelpaze biçimli şapka.',
 'Lameller sapa iner; beyaz-krem.',
 'Sap kısa ve yanda; ağaç gövdesine bitişik büyür.',
 'Beyaz-leylak grisi',
 'Ölü ya da zayıf geniş yapraklı ağaçlar üzerinde, serin havalarda yarı üst üste kümeler oluşturur. Ticari olarak yetiştirilir.'),
(11, 'Morchella esculenta', 'Kuzugöbeği', 'Morchellaceae', 'edible',
 'Petek biçimli, çukurlu-tümsekli; sarımsı-kahve, içi tamamen boş.',
 'Lamel ve gözenek yok; yüzey petek gibi.',
 'Beyaz-krem, içi boş sap; şapka sapa kenardan tamamen yapışık.',
 'Krem-soluk sarı',
 'İlkbaharda, yaprak döken ağaçların altında ve bozulmuş alanlarda çıkar. Pişirilerek yenir. Gyromitra esculenta ile karıştırılmamalıdır: dikey kesiti boş olmalıdır.'),
(12, 'Gyromitra esculenta', NULL, 'Discinaceae', 'deadly',
 'Beyin gibi kıvrımlı, kırmızımsı-kahve şapka; iç kısmı pamuksu ve odacıklı.',
 'Lamel ve gözenek yok.',
 'Kısa, kalın, pürüzlü sap; şapka sapa serbest.',
 'Soluk sarı-ochre',
 'Giromitrin içerir; çiğ ya da yetersiz pişmiş halde ölümcül olabilir, buharı bile zararlıdır. Platformda yenmez olarak işaretlenir.'),
(13, 'Macrolepiota procera', 'Şemsiye mantarı', 'Agaricaceae', 'edible',
 'Büyük (15-40 cm), önce yumurta sonra şemsiye biçimli şapka; kahverengi, iri pullu, ortada tümsek.',
 'Lameller beyaz, serbest.',
 'Uzun, yılan derisi desenli sap; hareketli çift halka.',
 'Beyaz',
 'Orman kenarı, meralar ve parklarda çıkar. Küçük Lepiota türleriyle karışabilir; boyut, yılan derisi desenli sap ve hareketli halka ayırt edicidir.'),
(14, 'Lepiota brunneoincarnata', NULL, 'Agaricaceae', 'deadly',
 'Küçük (3-6 cm), pembemsi-kahve pullu şapka.',
 'Lameller beyaz, serbest.',
 'İnce sap; zayıf halka kalıntısı.',
 'Beyaz',
 'Amatoksin içerir. Küçük, pullu şapkalı Lepiota türlerinin hiçbiri yenmemelidir.'),
(15, 'Armillaria mellea', 'Ballı mantar', 'Physalacriaceae', 'edible',
 'Bal sarısı-kahve, kenarı çizgili, ortada koyu pullar bulunan şapka.',
 'Lameller beyaz, hafif sapa iner.',
 'Halkalı sap; kütük ve ağaç diplerinde yoğun kümeler halinde çıkar.',
 'Beyaz',
 'Canlı ve ölü ağaçların gövdesi ve kökünde sonbaharda çıkar. İyice pişirilmelidir; çiğ ya da az pişmiş yenirse sindirim sorunu yapar. Ölümcül Galerina marginata ile karışabilir.'),
(16, 'Galerina marginata', NULL, 'Hymenogastraceae', 'deadly',
 'Küçük, bal-kahve, nemliyken kenarı çizgili şapka.',
 'Lameller açık kahve, olgunken pas rengi.',
 'İnce sap, zayıf halka; ağaç gövdesi üzerinde yetişir.',
 'Pas kahvesi',
 'Amatoksin içerir. Ballı mantarla ortak yaşam alanı paylaşır: spor baskısı pas kahvesidir, ballı mantarda beyazdır.'),
(17, 'Terfezia boudieri', 'Domalan', 'Pezizaceae', 'edible',
 'Toprak altı (hipojen) mantar; yuvarlak, yumru biçimli, kahverengi-bej dış yüzey.',
 'Lamel yok; içi etli, ince damarlı (gleba).',
 'Sap yok.',
 NULL,
 'İlkbaharda, Helianthemum bitkilerinin köklerinde, kumlu-kireçli step ve maki toprağında bulunur. Türkiye''de sevilen bir trüf türüdür.'),
(18, 'Agaricus bisporus', 'Kültür mantarı', 'Agaricaceae', 'edible',
 'Beyazdan kahverengiye değişen, etli şapka; gençken yarım küre, sonra dışbükey; yüzeyi pürüzsüz ya da hafif pullu.',
 'Lameller gençken pembe, olgunken çikolata kahvesi; sık dizili, serbest.',
 'Kısa, kalın, beyaz sap; ince, zarımsı halka; volva yok.',
 'Çikolata kahvesi',
 'Dünyada en çok yetiştirilen mantarlardandır; marketteki beyaz, kestane ve portobello mantarları bu türdür. Yabanisi Avrupa ve Kuzey Amerika''da çayırlarda seyrek çıkar; Türkiye''deki yabani yaşam alanı için kaynak bulunamadığından yaşam alanı boş bırakıldı. Doğada ölümcül Amanita phalloides ve zehirli Agaricus xanthodermus ile karışabilir: bu bilgi yetiştirilen ürün içindir, doğadan toplamak için yeterli değildir.'),
(19, 'Lentinula edodes', 'Şitake', 'Omphalotaceae', 'edible',
 'Kahverengi, dışbükey şapka; üzerinde açık renkli pullar bulunur, kuru havada yüzeyi çatlar.',
 'Lameller beyaz-krem, sık; yaşlandıkça koyulaşır.',
 'Beyazdan açık kahveye değişen, sert ve lifli sap; halka yok, volva yok.',
 'Beyaz',
 'Doğu ve Güneydoğu Asya''nın yerli türüdür; meşe, kayın ve kestane gibi yaprak döken ağaçların kütüklerinde ya da talaş bloklarında yetiştirilir. Türkiye''de doğal yaşam alanı için kaynak bulunamadı, bu yüzden yaşam alanı boş bırakıldı. Dışarıdaki aşılı kütükte ölümcül Galerina marginata gibi yabani türler de çıkabilir: şitakede halka hiç olmaz ve spor baskısı beyazdır.'),
(20, 'Hericium erinaceus', 'Aslan yelesi', 'Hericiaceae', 'edible',
 'Şapkasız, yuvarlağımsı tek gövde; beyaz, yaşlandıkça sarımsı krem; 30 cm genişliğe ulaşabilir.',
 'Lamel ve gözenek yok; gövdeden aşağıya 1-5 cm uzunluğunda, sivri uçlu, beyazımsı sarkık dişler iner.',
 'Belirgin sap yok, halka yok, volva yok; gövde ağaca kısa ve geniş bir tabanla bağlanır.',
 'Beyaz',
 'Sonbaharda, yaprak döken ağaçların, en çok meşe ve kayının gövde ve kütüklerinde çıkar; Türkiye''de seyrektir. Doğadakini yerinde bırakın: tür talaş bloklarında kolayca yetiştirilir. Diğer Hericium türleriyle karışabilir.'),
(21, 'Cyclocybe aegerita', 'Kavak mantarı', 'Tubariaceae', 'edible',
 'Soluk devetüyü ile kahverengi arası, ortası daha koyu, dışbükey, pürüzsüz şapka; kuru havada yüzeyi çatlar.',
 'Lameller krem, olgunken gri-kahveden tütün kahvesine döner; sapa yapışık.',
 'Krem-beyaz, yaşlandıkça koyulaşan, lifli sap; sarkık, zarımsı halka sporlarla kahverengi lekelenir; volva yok.',
 'Tütün kahvesi',
 'Eski adı Agrocybe aegerita ya da A. cylindracea. Yaşlı kavak gövdelerinde ve dere kenarlarında, ayrıca karaağaç, söğüt, meşe ve incirde, ilkbahar başından sonbahar sonuna kadar kümeler halinde çıkar. Yetiştiriciliği yapılır. Ölümcül Galerina marginata da odunda çıkar, halkalıdır ve kahverengi spor baskısı verir; kuşkulu örneği yemeyin.'),
(22, 'Flammulina filiformis', 'Enoki', 'Physalacriaceae', 'edible',
 'Okra sarısı ile sarı-kahve arası, küçük (en çok 4,5 cm), dışbükey, pürüzsüz, nemliyken yapışkan şapka; ışıksız yetiştirilen biçimde beyaz ve çok küçüktür.',
 'Lameller krem ile sarımsı beyaz arası.',
 'İnce, üstte soluk sarı, dibe doğru koyu kahveye dönen sap; halka yok, volva yok; ışıksız yetiştirilen biçimde uzun ve beyazdır.',
 'Beyaz',
 'Marketteki ince uzun beyaz enoki bu türdür; soğukta ve ışıksız yetiştirildiği için yabani biçimine benzemez. Doğal olarak Çin, Kore ve Japonya''da, yaprak döken ağaçların ölü odununda çıkar; Türkiye''de yaşam alanı bu yüzden boş bırakıldı. Türkiye''de görülen yakın akrabası Flammulina velutipes ayrı bir türdür. Odunda çıkan yabani örnekler ölümcül Galerina marginata ile karışabilir.');

INSERT INTO habitats (id, ecosystem, substrate, description) VALUES
(1, 'Akdeniz-Ege kızılçam ormanı',    'Pinus brutia',                     'Sıcak ve yarı kurak kıyı ormanları.'),
(2, 'İç Anadolu karaçam ormanı',      'Pinus nigra',                      'Kireçli ve kurakça dağ ormanları.'),
(3, 'Karadeniz kayın-göknar ormanı',  'Fagus orientalis, Abies nordmanniana', 'Nemli, yağışlı dağ ormanları.'),
(4, 'Yaprak döken meşe ormanı',       'Quercus spp.',                     'Geniş yapraklı meşe ormanları.'),
(5, 'Çayır ve mera',                  'Humuslu açık toprak',              'Otlatılan ya da gübrelenen açık alanlar.'),
(6, 'Ölü odun ve kütükler',           'Geniş yapraklı ağaç gövdesi',      'Çürüyen kütük, devrik ağaç ve yaşlı gövdeler.'),
(7, 'Akdeniz makisi ve step',         'Helianthemum spp.',                'Kumlu-kireçli, güneşli açık alanlar.'),
(8, 'Orman kenarı, park ve bahçe',    'Humuslu toprak, ağaç dibi',        'Yarı gölgeli, insan etkisindeki alanlar.');

INSERT INTO species_habitats (taxon_id, habitat_id, seasons) VALUES
(1, 4, 'summer,autumn'),
(2, 4, 'summer,autumn'),
(2, 3, 'autumn'),
(3, 3, 'autumn'),
(3, 2, 'autumn'),
(4, 3, 'summer,autumn'),
(4, 4, 'summer,autumn'),
(5, 3, 'summer,autumn'),
(5, 4, 'summer,autumn'),
(6, 6, 'autumn'),
(6, 4, 'autumn'),
(7, 5, 'summer,autumn'),
(7, 8, 'summer,autumn'),
(8, 8, 'summer,autumn'),
(8, 5, 'summer,autumn'),
(9, 1, 'autumn,winter'),
(9, 2, 'autumn'),
(10, 6, 'autumn,winter'),
(11, 4, 'spring'),
(11, 8, 'spring'),
(12, 2, 'spring'),
(13, 5, 'summer,autumn'),
(13, 8, 'summer,autumn'),
(14, 8, 'summer,autumn'),
(14, 5, 'summer,autumn'),
(15, 6, 'autumn'),
(15, 3, 'autumn'),
(16, 6, 'autumn,winter'),
(17, 7, 'spring'),
(20, 4, 'autumn'),
(20, 3, 'autumn'),
(20, 6, 'autumn'),
(21, 6, 'spring,summer,autumn');

INSERT INTO lookalikes (taxon_id, lookalike_taxon_id, distinguishing_features, risk_level) VALUES
(1, 2, 'Sultan mantarı: şapka turuncu-kırmızı, lamel ve sap SARI. Ölüm şapkası: şapka yeşilimsi-zeytin, lamel ve sap BEYAZ. Her iki türde de dipte beyaz volva bulunur; volvayı çıkarmadan toplamayın. Genç yumurta evresinde ayırt etmek çok güçtür.', 'deadly'),
(5, 6, 'Horoz mantarında gerçek lamel yok, sapa inen çatallı kıvrımlar var ve toprakta tek tek ya da dağınık çıkar; kayısı kokar. Omphalotus olearius gerçek ve ince lamellere sahiptir, odun ya da ağaç dibinde sıkı kümeler oluşturur.', 'high'),
(7, 8, 'Çayır mantarının sap tabanı kesilince sararmaz, kokusu hoştur. A. xanthodermus sap tabanında kromsarı leke yapar ve fenol (mürekkep) kokar.', 'high'),
(7, 2, 'Agaricus lamelleri gençken pembe, olgunken çikolata kahvesidir, volva yoktur. Amanita phalloides lamelleri hep beyazdır ve dipte volva bulunur. Beyaz lamelli ve volvalı hiçbir mantarı çayır mantarı sanıp yemeyin.', 'deadly'),
(11, 12, 'Gerçek kuzugöbeğini uzunlamasına kesin: şapka ve sap tamamen boş, şapka sapa yapışık, yüzey petek gibidir. Gyromitra esculenta beyin kıvrımlı, içi pamuksu-odacıklıdır.', 'deadly'),
(13, 14, 'Şemsiye mantarı büyüktür (15-40 cm), sap yılan derisi desenlidir ve halka hareketlidir. Lepiota brunneoincarnata küçüktür (3-6 cm), pembemsi-kahve pulludur ve ölümcüldür. Küçük Lepiota benzerlerini asla yemeyin.', 'deadly'),
(15, 16, 'Ballı mantar spor baskısı beyazdır, genelde büyük kümeler halinde çıkar, belirgin halkası vardır. Galerina marginata pas kahvesi spor baskısı verir, daha küçüktür ve ölümcüldür. Spor baskısı almadan odun üstü mantar toplamayın.', 'deadly'),
(10, 6, 'İstiridye mantarının şapkası gri, kahverengi ya da krem, spor baskısı beyaz-leylak grisidir; sapı kısa ve yandadır. Omphalotus olearius bütünüyle turuncudur, zehirlidir, kütük ve ağaç diplerinde kümeler oluşturur. Turuncu renkli hiçbir mantarı istiridye sanıp yemeyin.', 'high'),
(18, 2, 'Kültür mantarının lamelleri gençken pembe, olgunken çikolata kahvesidir; volva yoktur. Amanita phalloides lamelleri hep beyazdır, dipte volva bulunur, spor baskısı beyazdır. Kapalı genç örnekte lamel görünmez: mantarı dibinden çıkarıp boyuna kesin. Beyaz lamelli ya da volvalı hiçbir mantarı kültür mantarı sanıp yemeyin.', 'deadly'),
(18, 8, 'Kültür mantarı çizilince parlak sarı olmaz ve kokusu hoştur. A. xanthodermus sap tabanında kromsarı leke yapar ve fenol (mürekkep) kokar. Leke ve koku her örnekte belirgin değildir; yokluğu güvence sayılmaz.', 'high'),
(19, 16, 'Şitakede halka hiçbir yaşta bulunmaz ve spor baskısı beyazdır. Galerina marginata pas kahvesi spor baskısı verir, genelde halkalıdır ama halka düşebilir. Aşılı kütükte çıkan her mantar şitake değildir: spor baskısı almadan yemeyin.', 'deadly'),
(21, 16, 'İkisi de odunda çıkar, halkalıdır ve KAHVERENGİ spor baskısı verir: halka ve spor baskısı bu ikisini güvenle ayırmaz. Kavak mantarı daha iri, soluk şapkalı, kalın saplıdır, halkası sarkıktır. Galerina marginata küçük, bal-kahve şapkalı, ince saplıdır, halkası zayıftır. Doğadan toplanan örneği uzman onayı olmadan yemeyin.', 'deadly'),
(22, 16, 'Enokinin sapında halka yoktur, sap dibi koyu kahve ve kadifemsidir, spor baskısı beyazdır. Galerina marginata pas kahvesi spor baskısı verir ve genelde halkalıdır, ama halka düşebilir. Odunda çıkan küçük kahverengi mantarları spor baskısı almadan yemeyin.', 'deadly');

INSERT INTO guides (author_id, title, slug, category, summary, content) VALUES
(2, 'Doğadan mantar toplarken güvenlik kuralları', 'mantar-toplarken-guvenlik-kurallari', 'foraging_safety',
 'Zehirlenmeleri önlemek için temel kurallar.',
 'Kesin teşhis edemediğiniz hiçbir mantarı yemeyin. Bu platformdaki bilgiler uzman teşhisinin yerine geçmez.\n\nBir mantarı toplarken tamamını, tabandaki volva dahil, çıkarın. Şapka, lamel/gözenek, sap ve sap tabanının fotoğrafını çekin.\n\nPişirme, kurutma ya da dondurma amatoksin gibi zehirleri yok etmez. Yenilebilir bir türü bile yanında benzeri varsa ayrı sepette taşıyın.\n\nZehirlenme şüphesinde belirti beklemeyin: hemen 114 Ulusal Zehir Danışma Merkezi ya da acil servise başvurun ve kalan mantarı yanınızda götürün.'),
(2, 'Teşhiste dört anatomik açı: neden gerekli?', 'dort-anatomik-aci', 'taxonomy',
 'Gözlem formunda neden dört fotoğraf istendiği.',
 'Şapkanın üstten görünümü renk ve yüzey dokusunu gösterir. Lamel ya da gözenek altı, mantarın cinsini belirlemede en önemli ipucudur. Sap tabanı volva ve soğan biçimli taban gibi ölümcül Amanita özelliklerini gösterir. Boyuna kesit ise etin rengini, boşluğunu ve renk değişimini ortaya koyar.\n\nBu yüzden gözlem formu dört açıyı da zorunlu tutar. Eksik açılı gözlem uzman onayı için yetersizdir.'),
(2, 'İstiridye mantarı yetiştiriciliğine giriş', 'istiridye-mantari-yetistiriciligi', 'cultivation',
 'Pleurotus ostreatus için temel adımlar.',
 'İstiridye mantarı saman, odun talaşı ya da kahve telvesi gibi lignoselülozik atıklar üzerinde yetişir. Temel adımlar: substratı pastörize etmek, miselyum (tohum) ile karıştırmak, 10-14 gün karanlık ve ılık ortamda sarmasını beklemek, sonra nemli ve havadar bir yerde meyve vermeye bırakmaktır.\n\nTemiz ortam ve hijyen kritiktir: küf bulaşmış torbaları atın. Yetiştirme yalnızca tohumu güvenilir bir satıcıdan alınan, tür kesin olan kültürlerle yapılmalıdır.');

-- More guides (slugs differ from the block above).
INSERT INTO guides (author_id, title, slug, category, summary, content) VALUES
(2, 'Zehirli ve yenilebilir mantarı ayırt etme: doğru ve yanlış kurallar', 'zehirli-yenilebilir-mantar-ayirt-etme', 'foraging_safety',
 'Yaygın halk inanışlarının neden yanlış olduğu ve gerçekten işe yarayan gözlem adımları.',
 'Zehirli ve yenilebilir mantarı ayırt etmek için tek bir basit kural yoktur. Her tür tek tek, kesin olarak tanınmalıdır. Kuşkunuz varsa mantarı yemeyin.\n\nİşe yaramayan inanışlar:\n- Gümüş kaşık veya soğan zehri belli eder: yanlış.\n- Böcek veya salyangoz yediyse insana da zararsızdır: yanlış.\n- Pişirmek, kurutmak veya suda haşlamak zehri yok eder: yanlış. Ölümcül amatoksinler ısıdan etkilenmez.\n- Renkli mantarlar zehirli, beyaz olanlar yenilebilirdir: yanlış. Ölümcül Amanita phalloides soluk yeşilimsi veya beyaz olabilir.\n\nGerçekten gereken gözlem adımları:\n1. Mantarı keserek değil, tabanıyla birlikte çıkarın. Amanita türlerinde sap tabanındaki torba biçimli volva kritik bir ipucudur.\n2. Lamelleri, gözenekleri ve sap üzerindeki halkayı inceleyin. Halka ve volva birlikte varsa Amanita cinsinden şüphelenin.\n3. Mantarı ikiye bölün: et rengi, renk değişimi ve süt benzeri sıvı tür için ayırt edicidir.\n4. Spor baskısı alın: şapkayı bir gece kağıt üzerinde bekletin. Beyaz, pembe, kahverengi veya siyah olması aday türleri eler.\n5. Habitatı ve konak ağacı not edin, dört açıdan fotoğraf çekin.\n\nYenilebilir türlerin ölümcül benzerleri vardır. Örneğin sultan mantarı (Amanita caesarea) ile Amanita muscaria veya Amanita phalloides karıştırılabilir. Bu yüzden her tür sayfasındaki tehlikeli benzerler bölümünü okuyun.\n\nZehirlenme belirtileri gecikmeli olabilir: amatoksin zehirlenmesinde ilk belirtiler yemekten 6-24 saat sonra başlar ve bu aralıkta kişi iyi hissedebilir. Şüphelenirseniz beklemeyin: 112 veya Ulusal Zehir Danışma Merkezi 114 numarasını arayın, artakalan mantarı ve fotoğrafı saklayın.\n\nBu metin genel bilgidir ve uzman teşhisinin yerine geçmez; yenilebilirlik kararı için mikolog onayı gerekir.'),
(2, 'İstiridye mantarı: saman kompostu ve misel ile evde yetiştirme', 'istiridye-mantari-saman-misel-yetistirme', 'cultivation',
 'Pastörize saman substratı, misel (spawn) aşılama ve meyve verme aşamaları.',
 'İstiridye mantarı (Pleurotus ostreatus) yetiştirmesi en kolay mantarlardan biridir. Buğday veya arpa samanı, odun talaşı ya da kahve telvesi gibi lignoselülozik atıklar üzerinde gelişir. Not: Agaricus (kültür mantarı) için gereken fermente kompost ile karıştırmayın; istiridye için pastörize saman yeterlidir.\n\n1. Substrat hazırlığı\nSamanı 5-10 cm parçalara kesin. 65-80 °C suda 1-2 saat tutarak pastörize edin, sonra süzüp oda sıcaklığına inmesini bekleyin. Doğru nem için bir avuç samanı sıkın: birkaç damla süzülmeli, akmamalıdır (yaklaşık %60-65 nem).\n\n2. Misel (spawn) aşılama\nTahıl üzerinde üretilmiş miseli güvenilir bir satıcıdan alın. Ağırlıkça yaklaşık %3-5 oranında, temiz ellerle ve temiz bir yüzeyde samana karıştırın. Karışımı delikli plastik torbalara veya kovalara sıkıca doldurun.\n\n3. Misel sarma\nTorbaları 18-25 °C, karanlık ve sakin bir ortamda 10-21 gün bekletin. Substrat beyaz miselle tamamen sarıldığında bir sonraki aşamaya geçin.\n\n4. Meyve verme\nTorbaları 12-20 °C, yüksek nemli (%85-90), dolaylı ışıklı ve iyi havalanan bir yere alın. Torbada açılan deliklerden mantarlar çıkar. Havalandırma yetersizse sap uzar, şapka küçük kalır. Günde 1-2 kez ince sisleyin; doğrudan substrata su dökmeyin.\n\n5. Hasat\nŞapka kenarı hala hafif içe kıvrıkken, spor salmadan önce hasat edin. Bir hasattan sonra 1-2 dalga daha beklenebilir.\n\nHijyen ve sorun giderme\nYeşil, siyah veya turuncu küf (örneğin Trichoderma) görürseniz torbayı açmadan atın; sporlar diğer torbalara yayılır. Ekşi veya çürük koku aşırı nem ve bakteri belirtisidir. Yetiştirmede yalnızca türü kesin bilinen kültürler kullanın; doğadan toplanan mantarı yetiştirme materyali olarak kullanmayın.'),
(2, 'Türkiye mikobiyotası: çeşitlilik, bölgeler ve endemizm', 'turkiye-mikobiyotasi', 'endemic_species',
 'Türkiye macrofungus çeşitliliğinin coğrafi arka planı ve endemik tür bilgisinin sınırları.',
 'Türkiye; Avrupa-Sibirya, Akdeniz ve İran-Turan olmak üzere üç fitocoğrafya bölgesinin kesiştiği bir ülkedir. Karadeniz kıyısının nemli kayın, göknar ve ladin ormanlarından Akdeniz kızılçam ve maki bölgelerine, İç Anadolu bozkırından doğu dağlarına kadar çok farklı habitat sunar. Bu çeşitlilik zengin bir mikobiyota (mantar florası) oluşturur: ülkede iki bin civarı ve üzeri makrofungus türü kaydedilmiştir ve sayı yeni çalışmalarla artmaya devam etmektedir.\n\nBölgelere göre örnekler\n- Karadeniz: Boletus edulis (Porcini), Cantharellus cibarius (horoz mantarı).\n- Marmara ve Ege: meşe ve kayın ormanlarında Amanita caesarea (sultan mantarı), kızılçam altında Lactarius deliciosus.\n- İç Anadolu: ilkbaharda Morchella (kuzugöbeği) ve Terfezia (domalan, kum trüfü) türleri.\n\nEndemizm üzerine\nBitkilerin aksine Türkiye için doğrulanmış endemik mantar türlerinin sayısı sınırlıdır. Bunun nedeni mantarların sporla yayılması ve birçok bölgenin henüz yeterince taranmamış olmasıdır. Yeni bildirilen bir türün endemik sayılması için ayrıntılı morfolojik ve moleküler (DNA) çalışmalar ve komşu ülkelerin tarama verileri gerekir. Bu yüzden bir türü "endemik" diye etiketlemeden önce güncel bilimsel yayınları kontrol edin.\n\nVatandaş bilimin katkısı\nKonum, tarih ve dört açıdan fotoğrafla yapılan her gözlem, türlerin dağılımını anlamak için değerli bir veridir. Gözlemler uzman mikolog tarafından doğrulandığında bilimsel kayıt niteliği kazanır.\n\nBu metin genel bilgilendirme amaçlıdır; tür sayıları ve endemizm bilgisi bir mikolog tarafından güncel kaynaklara göre gözden geçirilmelidir.');

-- Demo observations (recorded_by = 'DEMO'). Verified rows were "verified" by the seed mycologist.
INSERT INTO observations (occurrence_id, user_id, taxon_id, scientific_name, decimal_latitude, decimal_longitude, locality_name, event_date, recorded_by, substrate_notes, verification_status, verified_by, verified_at) VALUES
(UUID(), 3, 1,    'Amanita caesarea',        40.600000, 31.280000, 'Abant, Bolu',                '2025-09-14', 'DEMO', 'Meşe altı, humuslu toprak',  'verified',   2, '2025-09-15 10:00:00'),
(UUID(), 3, 2,    'Amanita phalloides',      41.180000, 28.980000, 'Belgrad Ormanı, İstanbul',   '2025-10-18', 'DEMO', 'Meşe-kayın karışık orman',   'verified',   2, '2025-10-19 09:30:00'),
(UUID(), 3, 4,    'Boletus edulis',          41.180000, 41.820000, 'Artvin',                     '2025-09-27', 'DEMO', 'Kayın ormanı',               'verified',   2, '2025-09-28 11:00:00'),
(UUID(), 3, 5,    'Cantharellus cibarius',   40.690000, 39.660000, 'Maçka, Trabzon',             '2025-08-30', 'DEMO', 'Nemli kayın-göknar ormanı',  'verified',   2, '2025-08-31 14:00:00'),
(UUID(), 3, 11,   'Morchella esculenta',     39.840000, 32.800000, 'Eymir Gölü çevresi, Ankara', '2026-04-12', 'DEMO', 'Yaprak döken ağaç altı',    'verified',   2, '2026-04-13 10:30:00'),
(UUID(), 3, 17,   'Terfezia boudieri',       37.870000, 32.490000, 'Konya',                      '2026-03-28', 'DEMO', 'Helianthemum köklerinde',    'verified',   2, '2026-03-29 12:00:00'),
(UUID(), 3, NULL, 'Pleurotus ostreatus',     41.250000, 32.690000, 'Safranbolu, Karabük',        '2026-11-02', 'DEMO', 'Ölü kavak gövdesi',          'unverified', NULL, NULL),
(UUID(), 3, NULL, 'Macrolepiota procera',    39.750000, 30.480000, 'ESOGÜ Meşelik Kampüsü, Eskişehir', '2026-10-10', 'DEMO', 'Orman kenarı çayır',   'unverified', NULL, NULL),
(UUID(), 3, NULL, 'Lactarius deliciosus',    36.850000, 28.270000, 'Marmaris, Muğla',            '2026-11-08', 'DEMO', 'Kızılçam altı',              'unverified', NULL, NULL),
(UUID(), 3, NULL, 'Armillaria mellea',       40.070000, 29.220000, 'Uludağ, Bursa',              '2026-10-25', 'DEMO', 'Kütük üzerinde kümeler',     'unverified', NULL, NULL),
(UUID(), 3, NULL, 'Agaricus sp.',            36.980000, 30.460000, 'Termessos, Antalya',         '2026-11-12', 'DEMO', 'Açık otlak',                 'unverified', NULL, NULL),
(UUID(), 3, NULL, 'Amanita sp.',             41.070000, 33.780000, 'Ilgaz, Kastamonu',           '2026-10-05', 'DEMO', 'Karaçam altı; tür tartışmalı', 'disputed',  2, '2026-10-07 16:00:00');

-- Taxon photos from Wikimedia Commons (scripts/download_taxa_images.php); idempotent.
UPDATE taxa SET image_path = 'assets/img/taxa/amanita-caesarea.jpg', image_credit = 'Lazaregagnidze — CC BY-SA 3.0 — Wikimedia Commons' WHERE scientific_name = 'Amanita caesarea';
UPDATE taxa SET image_path = 'assets/img/taxa/amanita-phalloides.jpg', image_credit = 'George Chernilevsky — CC BY 4.0 — Wikimedia Commons' WHERE scientific_name = 'Amanita phalloides';
UPDATE taxa SET image_path = 'assets/img/taxa/amanita-muscaria.jpg', image_credit = 'Holger Krisp — CC BY 3.0 — Wikimedia Commons' WHERE scientific_name = 'Amanita muscaria';
UPDATE taxa SET image_path = 'assets/img/taxa/boletus-edulis.jpg', image_credit = 'George Chernilevsky — CC BY 4.0 — Wikimedia Commons' WHERE scientific_name = 'Boletus edulis';
UPDATE taxa SET image_path = 'assets/img/taxa/cantharellus-cibarius.jpg', image_credit = 'Andreas Kunze — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Cantharellus cibarius';
UPDATE taxa SET image_path = 'assets/img/taxa/omphalotus-olearius.jpg', image_credit = 'Björn S... — CC BY-SA 2.0 — Wikimedia Commons' WHERE scientific_name = 'Omphalotus olearius';
UPDATE taxa SET image_path = 'assets/img/taxa/agaricus-campestris.jpg', image_credit = 'Nissimnanach — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Agaricus campestris';
UPDATE taxa SET image_path = 'assets/img/taxa/agaricus-xanthodermus.jpg', image_credit = 'Tomasz Sobczak — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Agaricus xanthodermus';
UPDATE taxa SET image_path = 'assets/img/taxa/lactarius-deliciosus.jpg', image_credit = 'Jack Bain — CC BY 4.0 — Wikimedia Commons' WHERE scientific_name = 'Lactarius deliciosus';
UPDATE taxa SET image_path = 'assets/img/taxa/pleurotus-ostreatus.jpg', image_credit = 'Dominicus Johannes Bergsma — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Pleurotus ostreatus';
UPDATE taxa SET image_path = 'assets/img/taxa/morchella-esculenta.jpg', image_credit = 'Krzysztof Ziarnek, Kenraiz — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Morchella esculenta';
UPDATE taxa SET image_path = 'assets/img/taxa/gyromitra-esculenta.jpg', image_credit = 'Marko Vainu — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Gyromitra esculenta';
UPDATE taxa SET image_path = 'assets/img/taxa/macrolepiota-procera.jpg', image_credit = 'Steinsplitter — CC BY-SA 3.0 — Wikimedia Commons' WHERE scientific_name = 'Macrolepiota procera';
UPDATE taxa SET image_path = 'assets/img/taxa/lepiota-brunneoincarnata.jpg', image_credit = 'Murselin Guney (Beyrek) — CC BY-SA 3.0 — Wikimedia Commons' WHERE scientific_name = 'Lepiota brunneoincarnata';
UPDATE taxa SET image_path = 'assets/img/taxa/armillaria-mellea.jpg', image_credit = 'Stu\'s Images — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Armillaria mellea';
UPDATE taxa SET image_path = 'assets/img/taxa/galerina-marginata.jpg', image_credit = 'EmillimeS — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Galerina marginata';
UPDATE taxa SET image_path = 'assets/img/taxa/agaricus-bisporus.jpg', image_credit = 'Jose Angel Urquia Goitia — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Agaricus bisporus';
UPDATE taxa SET image_path = 'assets/img/taxa/lentinula-edodes.jpg', image_credit = 'Holger Krisp — CC BY 3.0 — Wikimedia Commons' WHERE scientific_name = 'Lentinula edodes';
UPDATE taxa SET image_path = 'assets/img/taxa/hericium-erinaceus.jpg', image_credit = 'Igelstachelbart,_Hericium_erinaceus.jpg: Lebrac derivative work: Ak ccm — CC BY-SA 3.0 — Wikimedia Commons' WHERE scientific_name = 'Hericium erinaceus';
UPDATE taxa SET image_path = 'assets/img/taxa/cyclocybe-aegerita.jpg', image_credit = 'Jose Luis Cernadas Iglesias — CC BY 2.0 — Wikimedia Commons' WHERE scientific_name = 'Cyclocybe aegerita';
UPDATE taxa SET image_path = 'assets/img/taxa/flammulina-filiformis.jpg', image_credit = 'Sharon Squazzo — CC BY 4.0 — Wikimedia Commons' WHERE scientific_name = 'Flammulina filiformis';

-- Culinary notes: only taxa recorded as edible (the edibility guard is part of every statement); idempotent.
UPDATE taxa SET recipe_title = 'Tereyağında soteli sultan mantarı ve yumurta', recipe_notes = 'Malzemeler: 250 g temiz sultan mantarı, 1 yemek kaşığı tereyağı, 1 yemek kaşığı zeytinyağı, 1 diş sarımsak, 2 yumurta, tuz, karabiber, taze maydanoz.
Hazırlık: Mantarları nemli bir bezle silin, bol suda bekletmeyin. Dip kısmındaki toprağı ve volvanın kalıntılarını temizleyin, şapkayı 4 parçaya bölün.
Pişirme: Tereyağı ve zeytinyağını orta ateşte ısıtın, sarımsağı 30 saniye çevirin. Mantarları ekleyin; suyunu salıp çekene kadar yaklaşık 8-10 dakika, tamamen pişene dek karıştırarak sote edin. Tuz ve karabiberi sonda ekleyin. Üzerine yumurtaları kırıp kapağı kapalı 3-4 dakika pişirin.
Uyarılar: Mantarı çiğ tüketmeyin, mutlaka tam pişirin. Bu tür ölümcül zehirli Amanita phalloides ve zehirli Amanita muscaria ile karıştırılabilir; ayırt etmek yalnızca uzman mikologun işidir. İlk kez yiyorsanız küçük bir miktarla başlayın.
Servis: Közlenmiş ekmek ve taze maydanozla sıcak servis edin.' WHERE scientific_name = 'Amanita caesarea' AND edibility = 'edible';
UPDATE taxa SET recipe_title = 'Porçinili linguine', recipe_notes = 'Malzemeler: 300 g taze porçini, 250 g linguine, 1 soğan, 2 diş sarımsak, 2 yemek kaşığı tereyağı, 1 yemek kaşığı zeytinyağı, tuz, karabiber, taze maydanoz.
Hazırlık: Mantarları fırçayla temizleyin, sapın alt ucunu ve böceklenmiş yerleri kesin. İri dilimler halinde doğrayın.
Pişirme: Tereyağı ve zeytinyağında soğanı yumuşayana kadar 5 dakika kavurun, sarımsağı ekleyin. Mantarları ekleyip orta-yüksek ateşte 10-12 dakika, suyunu çekip hafif kızarana dek pişirin. Haşlanmış linguineyi ve bir kepçe haşlama suyunu ekleyip 1-2 dakika karıştırın. Maydanozu en son serpin.
Uyarılar: Mantar tamamen pişmeden yenmemelidir. Acı tadı olan, kesilince renk değiştiren veya gözenekleri kırmızımsı olan örnekleri kullanmayın; bunlar başka bir türe ait olabilir. Türün uzman tarafından doğrulanması şarttır.
Servis: Rendelenmiş sert peynir ve taze karabiberle servis edin.' WHERE scientific_name = 'Boletus edulis' AND edibility = 'edible';
UPDATE taxa SET recipe_title = 'Horoz mantarlı omlet', recipe_notes = 'Malzemeler: 200 g horoz mantarı, 4 yumurta, 1 yemek kaşığı tereyağı, 1 küçük arpacık soğan, tuz, karabiber, taze frenk soğanı.
Hazırlık: Mantarları kuru bir fırçayla temizleyin, çok kirliyse hızla yıkayıp kurulayın. Büyük parçaları elle ikiye ayırın.
Pişirme: Kuru tavada mantarları orta ateşte 5 dakika pişirerek suyunu buharlaştırın. Tereyağı ve doğranmış soğanı ekleyip 4-5 dakika daha pişirin. Çırpılmış yumurtaları ekleyin, kısık ateşte altı tutana ve üstü sertleşene kadar pişirin.
Uyarılar: Mantarı çiğ yemeyin. Omphalotus olearius gibi zehirli turuncu mantarlarla karıştırılabilir; gerçek lamel yerine çatallı kıvrımlar, sapa inen yapı ve kayısı kokusu uzman tarafından doğrulanmalıdır.
Servis: Frenk soğanı serpip taze ekmekle sıcak servis edin.' WHERE scientific_name = 'Cantharellus cibarius' AND edibility = 'edible';
UPDATE taxa SET recipe_title = 'Çayır mantarı ızgara', recipe_notes = 'Malzemeler: 300 g çayır mantarı, 2 yemek kaşığı zeytinyağı, 1 diş ezilmiş sarımsak, tuz, karabiber, limon suyu, maydanoz.
Hazırlık: Mantarların zarını ve sap dibini temizleyin. Yalnızca pembe veya çikolata kahvesi lamelli, sıkılınca sararmayan örnekleri kullanın. Yıkamak yerine nemli bezle silin.
Pişirme: Mantarları zeytinyağı, sarımsak ve tuzla harmanlayın. Önceden ısıtılmış tavada veya ızgarada her yüzünü 4-5 dakika, tamamen yumuşayana ve suyunu salıp çekene kadar pişirin.
Uyarılar: Çiğ tüketmeyin. Sıkılınca sararan ve fenol kokan Agaricus xanthodermus ile, beyaz lamelli ölümcül Amanita türleriyle karıştırılabilir; lamel rengi ve volva kontrolü uzman tarafından yapılmalıdır.
Servis: Limon ve doğranmış maydanozla ılık servis edin.' WHERE scientific_name = 'Agaricus campestris' AND edibility = 'edible';
UPDATE taxa SET recipe_title = 'Kanlıca mantarı tava', recipe_notes = 'Malzemeler: 300 g kanlıca mantarı, 2 yemek kaşığı zeytinyağı, 1 soğan, 2 diş sarımsak, tuz, karabiber, biraz maydanoz.
Hazırlık: Mantarları kuru fırçayla temizleyin, sapın içi boşsa veya böceklenmişse kesin. Dilimleyin.
Pişirme: Zeytinyağında doğranmış soğanı 4 dakika kavurun, sarımsağı ekleyin. Mantar dilimlerini ekleyip orta ateşte 12-15 dakika, suyu çekilip kenarları kızarana dek pişirin. Tuzu en son ekleyin.
Uyarılar: Çiğ yemeyin; iyi pişirin. Kesilince turuncu-havuç renkli süt akması ayırt edici özelliktir, ancak benzer türler vardır; yenilebilirlik için uzman doğrulaması gerekir. Yaşlı, yeşile dönmüş veya kurtlanmış örnekleri kullanmayın.
Servis: Közlenmiş ekmek veya pilavın yanında sıcak servis edin.' WHERE scientific_name = 'Lactarius deliciosus' AND edibility = 'edible';
UPDATE taxa SET recipe_title = 'Sebzeli istiridye mantarı sote', recipe_notes = 'Malzemeler: 300 g istiridye mantarı, 1 yeşil biber, 1 küçük havuç, 2 diş sarımsak, 2 yemek kaşığı zeytinyağı, 1 tatlı kaşığı susam, tuz, karabiber.
Hazırlık: Ağaçla temas eden alt ucu kesin, mantarları elle şeritler halinde ayırın. Çok kirliyse kısaca silin; suya batırmayın.
Pişirme: Biberi ve havucu ince şeritler halinde doğrayın. Geniş bir tavayı iyice ısıtın, mantarları yağsız 5 dakika pişirip suyunu buharlaştırın. Zeytinyağını, havucu, biberi ve sarımsağı ekleyin; mantarlar tamamen pişene kadar 8-10 dakika daha çevirin. Tuz ve karabiberle tatlandırın.
Uyarılar: Çiğ tüketmeyin, iyice pişirin. Sert ve yaşlı örneklerin sapı lifli olur, kullanmayın. Yabani örnekte türü uzman mikologa doğrulatmadan toplamayın.
Servis: Üzerine susam serpip pilavla sıcak servis edin.' WHERE scientific_name = 'Pleurotus ostreatus' AND edibility = 'edible';
UPDATE taxa SET recipe_title = 'Kuzugöbekli omlet', recipe_notes = 'Malzemeler: 200 g taze kuzugöbeği, 4 yumurta, 2 yemek kaşığı tereyağı, 1 arpacık soğan, tuz, karabiber, servis için yeşil salata.
Hazırlık: Mantarları boyuna ikiye kesip içinin boş olduğunu kontrol edin; içi dolu veya pamuksu olanları atın. Petek oyuklarındaki toprak ve böcekler için ılık tuzlu suda kısaca çalkalayıp iyice süzün.
Pişirme: Kuzugöbeği çiğ yenmez. Önce 5 dakika kaynar suda haşlayıp suyunu dökün. Tereyağında soğanı kavurun, mantarları ekleyip 10-15 dakika, tamamen pişene kadar sote edin. Çırpılmış yumurtaları ekleyin, kısık ateşte altı tutana ve üstü sertleşene kadar pişirin.
Uyarılar: Çiğ veya az pişmiş kuzugöbeği sindirim sorunlarına yol açabilir; asla çiğ tüketmeyin. Gyromitra esculenta gibi ölümcül zehirli sahte kuzugöbekleriyle karıştırılabilir; beyin gibi kıvrımlı, içi pamuksu olanları kesinlikle yemeyin ve türü uzmana doğrulatın. Alkolle birlikte tüketmeyin.
Servis: Yeşil salatayla sıcak servis edin.' WHERE scientific_name = 'Morchella esculenta' AND edibility = 'edible';
UPDATE taxa SET recipe_title = 'Haşlanıp sote edilen ballı mantar', recipe_notes = 'Malzemeler: 300 g ballı mantar (yalnızca şapkalar ve genç sap kısımları), 1 soğan, 2 yemek kaşığı zeytinyağı, tuz, karabiber, dereotu.
Hazırlık: Lifli, sert sapları ayırıp atın, şapkaları temizleyin. Yalnızca genç ve sağlam örnekleri kullanın.
Pişirme: Ballı mantar çiğ yenmez ve mutlaka uzun pişirilmelidir. Önce kaynar suda en az 15 dakika haşlayın ve suyunu dökün. Ardından zeytinyağında soğanla birlikte 10 dakika daha sote edin; tamamen yumuşamış olmalıdır.
Uyarılar: Az pişmiş ballı mantar mide-bağırsak şikâyetlerine neden olabilir; bazı kişiler duyarlıdır, ilk seferde küçük porsiyon tüketin. Kütük üzerinde yetişen zehirli Galerina marginata ile karıştırılabilir; spor izi ve halka yapısı uzman tarafından doğrulanmalıdır. Alkolle birlikte tüketmeyin.
Servis: Dereotu ve yoğurtla ılık servis edin.' WHERE scientific_name = 'Armillaria mellea' AND edibility = 'edible';
UPDATE taxa SET recipe_title = 'Domalan güveç', recipe_notes = 'Malzemeler: 250 g domalan, 1 soğan, 1 yemek kaşığı tereyağı, 1 yemek kaşığı zeytinyağı, 1 su bardağı et suyu veya su, tuz, karabiber.
Hazırlık: Domalanları bol suda fırçayla yıkayarak kumdan arındırın, kabuğunu hafifçe soyun, dilimleyin veya bütün bırakın.
Pişirme: Tereyağı ve zeytinyağında soğanı 5 dakika kavurun. Domalanları ekleyip 5 dakika çevirin, suyu ilave edin. Kapağı kapalı kısık ateşte 20-25 dakika, tamamen yumuşayana kadar pişirin. Tuz ve karabiberi sonda ekleyin.
Uyarılar: Toprak altında yetiştiği için kum ve toprak içerir, çok iyi yıkayın. Çiğ tüketmeyin. Toprak altı mantarlarının tanısı yalnızca uzman tarafından yapılabilir; benzer görünümlü zehirli türler bulunabilir.
Servis: Pilav veya köy ekmeğiyle sıcak servis edin.' WHERE scientific_name = 'Terfezia boudieri' AND edibility = 'edible';

-- Dish photos from Wikimedia Commons (scripts/download_taxa_images.php --recipes); idempotent.
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/amanita-caesarea.jpg', recipe_image_credit = 'Yaqui — CC BY-SA 3.0 — Wikimedia Commons', recipe_image_subject = 'Sultan mantarı' WHERE scientific_name = 'Amanita caesarea' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/boletus-edulis.jpg', recipe_image_credit = 'McPig — CC BY 2.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Boletus edulis' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/cantharellus-cibarius.jpg', recipe_image_credit = 'Arnaud 25 — CC BY-SA 3.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Cantharellus cibarius' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/agaricus-campestris.jpg', recipe_image_credit = 'Andreas Kunze — CC BY-SA 3.0 — Wikimedia Commons', recipe_image_subject = 'Çayır mantarı' WHERE scientific_name = 'Agaricus campestris' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/lactarius-deliciosus.jpg', recipe_image_credit = 'AS Photography from Poland — CC BY 4.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Lactarius deliciosus' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/pleurotus-ostreatus.jpg', recipe_image_credit = '차차PD — CC BY 4.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Pleurotus ostreatus' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/morchella-esculenta.jpg', recipe_image_credit = 'Arnaud 25 — CC BY-SA 4.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Morchella esculenta' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/armillaria-mellea.jpg', recipe_image_credit = 'Dmitry Brant — CC BY-SA 4.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Armillaria mellea' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/terfezia-boudieri.jpg', recipe_image_credit = 'Thomas Pruß — CC BY-SA 3.0 — Wikimedia Commons', recipe_image_subject = 'Domalan (Terfezia cinsi, türü belirtilmemiş)' WHERE scientific_name = 'Terfezia boudieri' AND edibility = 'edible';
