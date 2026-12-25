-- Five cultivated species, their habitats and their dangerous doubles, plus the missing Omphalotus warning for the oyster mushroom.
-- Upload the five new JPEGs in assets/img/taxa/ together with this. Import before 20261225_gbif_occurrences.sql.
--   mysql -u root mantar_db < database/migrations/20261225_cultivated_taxa.sql
-- Safe to run twice: only missing rows are added, so a label or a text edited later is never overwritten.
-- A species is skipped while its dangerous double is not in the catalogue: it must never be shown as edible without that warning.
--
-- SAFETY: the label "edible" is a decision of the site owner (2026-12-25), not generated and not confirmed by an expert.
-- Edibility, traits and look-alikes below MUST be reviewed by a mycologist.
-- Sources:
--   Agaricus bisporus: first-nature.com/fungi/agaricus-bisporus.php, first-nature.com/fungi/agaricus-xanthodermus.php,
--     blog.mycology.cornell.edu/2006/11/28/the-destroying-angel (white-spored Amanita taken for Agaricus)
--   Lentinula edodes: smallfarms.cornell.edu/section-2-enterprise-planning, en.wikipedia.org/wiki/Shiitake
--   Hericium erinaceus: first-nature.com/fungi/hericium-erinaceus.php and the General Directorate of Forestry (OGM) book
--     "Common Edible Mushrooms from Türkiye and the Mediterranean Basin", p. 80-81 (habitat and season in Türkiye)
--   Cyclocybe aegerita: the same OGM book, p. 72-73, and first-nature.com/fungi/cyclocybe-cylindracea.php. No source found names Galerina as
--     its double: that warning is inferred from shared traits (wood, ring, brown spores) and errs on the side of caution.
--   Flammulina filiformis: en.wikipedia.org/wiki/Flammulina_filiformis; double: mdc.mo.gov/discover-nature/field-guide/deadly-galerina
--   Pleurotus / Omphalotus: en.wikipedia.org/wiki/Pleurotus_ostreatus names the relatives O. nidiformis and O. olivascens as toxic doubles;
--     no source found names O. olearius itself: that pair is inferred. Its traits: mlbs.virginia.edu/organism/jack-o-lantern-mushroom
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO taxa (scientific_name, common_name_tr, family, edibility, cap_features, gill_pore_features, stipe_volva_features, spore_print_color, description, image_path, image_credit)
SELECT 'Agaricus bisporus', 'Kültür mantarı', 'Agaricaceae', 'edible',
 'Beyazdan kahverengiye değişen, etli şapka; gençken yarım küre, sonra dışbükey; yüzeyi pürüzsüz ya da hafif pullu.',
 'Lameller gençken pembe, olgunken çikolata kahvesi; sık dizili, serbest.',
 'Kısa, kalın, beyaz sap; ince, zarımsı halka; volva yok.',
 'Çikolata kahvesi',
 'Dünyada en çok yetiştirilen mantarlardandır; marketteki beyaz, kestane ve portobello mantarları bu türdür. Yabanisi Avrupa ve Kuzey Amerika''da çayırlarda seyrek çıkar; Türkiye''deki yabani yaşam alanı için kaynak bulunamadığından yaşam alanı boş bırakıldı. Doğada ölümcül Amanita phalloides ve zehirli Agaricus xanthodermus ile karışabilir: bu bilgi yetiştirilen ürün içindir, doğadan toplamak için yeterli değildir.',
 'assets/img/taxa/agaricus-bisporus.jpg', 'Jose Angel Urquia Goitia — CC BY-SA 4.0 — Wikimedia Commons'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Agaricus bisporus')
 AND EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Amanita phalloides')
 AND EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Agaricus xanthodermus');

INSERT INTO taxa (scientific_name, common_name_tr, family, edibility, cap_features, gill_pore_features, stipe_volva_features, spore_print_color, description, image_path, image_credit)
SELECT 'Lentinula edodes', 'Şitake', 'Omphalotaceae', 'edible',
 'Kahverengi, dışbükey şapka; üzerinde açık renkli pullar bulunur, kuru havada yüzeyi çatlar.',
 'Lameller beyaz-krem, sık; yaşlandıkça koyulaşır.',
 'Beyazdan açık kahveye değişen, sert ve lifli sap; halka yok, volva yok.',
 'Beyaz',
 'Doğu ve Güneydoğu Asya''nın yerli türüdür; meşe, kayın ve kestane gibi yaprak döken ağaçların kütüklerinde ya da talaş bloklarında yetiştirilir. Türkiye''de doğal yaşam alanı için kaynak bulunamadı, bu yüzden yaşam alanı boş bırakıldı. Dışarıdaki aşılı kütükte ölümcül Galerina marginata gibi yabani türler de çıkabilir: şitakede halka hiç olmaz ve spor baskısı beyazdır.',
 'assets/img/taxa/lentinula-edodes.jpg', 'Holger Krisp — CC BY 3.0 — Wikimedia Commons'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Lentinula edodes')
 AND EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Galerina marginata');

INSERT INTO taxa (scientific_name, common_name_tr, family, edibility, cap_features, gill_pore_features, stipe_volva_features, spore_print_color, description, image_path, image_credit)
SELECT 'Hericium erinaceus', 'Aslan yelesi', 'Hericiaceae', 'edible',
 'Şapkasız, yuvarlağımsı tek gövde; beyaz, yaşlandıkça sarımsı krem; 30 cm genişliğe ulaşabilir.',
 'Lamel ve gözenek yok; gövdeden aşağıya 1-5 cm uzunluğunda, sivri uçlu, beyazımsı sarkık dişler iner.',
 'Belirgin sap yok, halka yok, volva yok; gövde ağaca kısa ve geniş bir tabanla bağlanır.',
 'Beyaz',
 'Sonbaharda, yaprak döken ağaçların, en çok meşe ve kayının gövde ve kütüklerinde çıkar; Türkiye''de seyrektir. Doğadakini yerinde bırakın: tür talaş bloklarında kolayca yetiştirilir. Diğer Hericium türleriyle karışabilir.',
 'assets/img/taxa/hericium-erinaceus.jpg', 'Igelstachelbart,_Hericium_erinaceus.jpg: Lebrac derivative work: Ak ccm — CC BY-SA 3.0 — Wikimedia Commons'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Hericium erinaceus');

INSERT INTO taxa (scientific_name, common_name_tr, family, edibility, cap_features, gill_pore_features, stipe_volva_features, spore_print_color, description, image_path, image_credit)
SELECT 'Cyclocybe aegerita', 'Kavak mantarı', 'Tubariaceae', 'edible',
 'Soluk devetüyü ile kahverengi arası, ortası daha koyu, dışbükey, pürüzsüz şapka; kuru havada yüzeyi çatlar.',
 'Lameller krem, olgunken gri-kahveden tütün kahvesine döner; sapa yapışık.',
 'Krem-beyaz, yaşlandıkça koyulaşan, lifli sap; sarkık, zarımsı halka sporlarla kahverengi lekelenir; volva yok.',
 'Tütün kahvesi',
 'Eski adı Agrocybe aegerita ya da A. cylindracea. Yaşlı kavak gövdelerinde ve dere kenarlarında, ayrıca karaağaç, söğüt, meşe ve incirde, ilkbahar başından sonbahar sonuna kadar kümeler halinde çıkar. Yetiştiriciliği yapılır. Ölümcül Galerina marginata da odunda çıkar, halkalıdır ve kahverengi spor baskısı verir; kuşkulu örneği yemeyin.',
 'assets/img/taxa/cyclocybe-aegerita.jpg', 'Jose Luis Cernadas Iglesias — CC BY 2.0 — Wikimedia Commons'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Cyclocybe aegerita')
 AND EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Galerina marginata');

INSERT INTO taxa (scientific_name, common_name_tr, family, edibility, cap_features, gill_pore_features, stipe_volva_features, spore_print_color, description, image_path, image_credit)
SELECT 'Flammulina filiformis', 'Enoki', 'Physalacriaceae', 'edible',
 'Okra sarısı ile sarı-kahve arası, küçük (en çok 4,5 cm), dışbükey, pürüzsüz, nemliyken yapışkan şapka; ışıksız yetiştirilen biçimde beyaz ve çok küçüktür.',
 'Lameller krem ile sarımsı beyaz arası.',
 'İnce, üstte soluk sarı, dibe doğru koyu kahveye dönen sap; halka yok, volva yok; ışıksız yetiştirilen biçimde uzun ve beyazdır.',
 'Beyaz',
 'Marketteki ince uzun beyaz enoki bu türdür; soğukta ve ışıksız yetiştirildiği için yabani biçimine benzemez. Doğal olarak Çin, Kore ve Japonya''da, yaprak döken ağaçların ölü odununda çıkar; Türkiye''de yaşam alanı bu yüzden boş bırakıldı. Türkiye''de görülen yakın akrabası Flammulina velutipes ayrı bir türdür. Odunda çıkan yabani örnekler ölümcül Galerina marginata ile karışabilir.',
 'assets/img/taxa/flammulina-filiformis.jpg', 'Sharon Squazzo — CC BY 4.0 — Wikimedia Commons'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Flammulina filiformis')
 AND EXISTS (SELECT 1 FROM taxa WHERE scientific_name = 'Galerina marginata');

INSERT INTO species_habitats (taxon_id, habitat_id, seasons)
SELECT t.id, h.id, 'autumn' FROM taxa t JOIN habitats h ON h.ecosystem = 'Yaprak döken meşe ormanı'
WHERE t.scientific_name = 'Hericium erinaceus' AND NOT EXISTS (SELECT 1 FROM species_habitats s WHERE s.taxon_id = t.id AND s.habitat_id = h.id);
INSERT INTO species_habitats (taxon_id, habitat_id, seasons)
SELECT t.id, h.id, 'autumn' FROM taxa t JOIN habitats h ON h.ecosystem = 'Karadeniz kayın-göknar ormanı'
WHERE t.scientific_name = 'Hericium erinaceus' AND NOT EXISTS (SELECT 1 FROM species_habitats s WHERE s.taxon_id = t.id AND s.habitat_id = h.id);
INSERT INTO species_habitats (taxon_id, habitat_id, seasons)
SELECT t.id, h.id, 'autumn' FROM taxa t JOIN habitats h ON h.ecosystem = 'Ölü odun ve kütükler'
WHERE t.scientific_name = 'Hericium erinaceus' AND NOT EXISTS (SELECT 1 FROM species_habitats s WHERE s.taxon_id = t.id AND s.habitat_id = h.id);
INSERT INTO species_habitats (taxon_id, habitat_id, seasons)
SELECT t.id, h.id, 'spring,summer,autumn' FROM taxa t JOIN habitats h ON h.ecosystem = 'Ölü odun ve kütükler'
WHERE t.scientific_name = 'Cyclocybe aegerita' AND NOT EXISTS (SELECT 1 FROM species_habitats s WHERE s.taxon_id = t.id AND s.habitat_id = h.id);

INSERT INTO lookalikes (taxon_id, lookalike_taxon_id, distinguishing_features, risk_level)
SELECT a.id, b.id, 'İstiridye mantarının şapkası gri, kahverengi ya da krem, spor baskısı beyaz-leylak grisidir; sapı kısa ve yandadır. Omphalotus olearius bütünüyle turuncudur, zehirlidir, kütük ve ağaç diplerinde kümeler oluşturur. Turuncu renkli hiçbir mantarı istiridye sanıp yemeyin.', 'high'
FROM taxa a JOIN taxa b ON b.scientific_name = 'Omphalotus olearius'
WHERE a.scientific_name = 'Pleurotus ostreatus' AND NOT EXISTS (SELECT 1 FROM lookalikes l WHERE l.taxon_id = a.id AND l.lookalike_taxon_id = b.id);
INSERT INTO lookalikes (taxon_id, lookalike_taxon_id, distinguishing_features, risk_level)
SELECT a.id, b.id, 'Kültür mantarının lamelleri gençken pembe, olgunken çikolata kahvesidir; volva yoktur. Amanita phalloides lamelleri hep beyazdır, dipte volva bulunur, spor baskısı beyazdır. Kapalı genç örnekte lamel görünmez: mantarı dibinden çıkarıp boyuna kesin. Beyaz lamelli ya da volvalı hiçbir mantarı kültür mantarı sanıp yemeyin.', 'deadly'
FROM taxa a JOIN taxa b ON b.scientific_name = 'Amanita phalloides'
WHERE a.scientific_name = 'Agaricus bisporus' AND NOT EXISTS (SELECT 1 FROM lookalikes l WHERE l.taxon_id = a.id AND l.lookalike_taxon_id = b.id);
INSERT INTO lookalikes (taxon_id, lookalike_taxon_id, distinguishing_features, risk_level)
SELECT a.id, b.id, 'Kültür mantarı çizilince parlak sarı olmaz ve kokusu hoştur. A. xanthodermus sap tabanında kromsarı leke yapar ve fenol (mürekkep) kokar. Leke ve koku her örnekte belirgin değildir; yokluğu güvence sayılmaz.', 'high'
FROM taxa a JOIN taxa b ON b.scientific_name = 'Agaricus xanthodermus'
WHERE a.scientific_name = 'Agaricus bisporus' AND NOT EXISTS (SELECT 1 FROM lookalikes l WHERE l.taxon_id = a.id AND l.lookalike_taxon_id = b.id);
INSERT INTO lookalikes (taxon_id, lookalike_taxon_id, distinguishing_features, risk_level)
SELECT a.id, b.id, 'Şitakede halka hiçbir yaşta bulunmaz ve spor baskısı beyazdır. Galerina marginata pas kahvesi spor baskısı verir, genelde halkalıdır ama halka düşebilir. Aşılı kütükte çıkan her mantar şitake değildir: spor baskısı almadan yemeyin.', 'deadly'
FROM taxa a JOIN taxa b ON b.scientific_name = 'Galerina marginata'
WHERE a.scientific_name = 'Lentinula edodes' AND NOT EXISTS (SELECT 1 FROM lookalikes l WHERE l.taxon_id = a.id AND l.lookalike_taxon_id = b.id);
INSERT INTO lookalikes (taxon_id, lookalike_taxon_id, distinguishing_features, risk_level)
SELECT a.id, b.id, 'İkisi de odunda çıkar, halkalıdır ve KAHVERENGİ spor baskısı verir: halka ve spor baskısı bu ikisini güvenle ayırmaz. Kavak mantarı daha iri, soluk şapkalı, kalın saplıdır, halkası sarkıktır. Galerina marginata küçük, bal-kahve şapkalı, ince saplıdır, halkası zayıftır. Doğadan toplanan örneği uzman onayı olmadan yemeyin.', 'deadly'
FROM taxa a JOIN taxa b ON b.scientific_name = 'Galerina marginata'
WHERE a.scientific_name = 'Cyclocybe aegerita' AND NOT EXISTS (SELECT 1 FROM lookalikes l WHERE l.taxon_id = a.id AND l.lookalike_taxon_id = b.id);
INSERT INTO lookalikes (taxon_id, lookalike_taxon_id, distinguishing_features, risk_level)
SELECT a.id, b.id, 'Enokinin sapında halka yoktur, sap dibi koyu kahve ve kadifemsidir, spor baskısı beyazdır. Galerina marginata pas kahvesi spor baskısı verir ve genelde halkalıdır, ama halka düşebilir. Odunda çıkan küçük kahverengi mantarları spor baskısı almadan yemeyin.', 'deadly'
FROM taxa a JOIN taxa b ON b.scientific_name = 'Galerina marginata'
WHERE a.scientific_name = 'Flammulina filiformis' AND NOT EXISTS (SELECT 1 FROM lookalikes l WHERE l.taxon_id = a.id AND l.lookalike_taxon_id = b.id);

COMMIT;
