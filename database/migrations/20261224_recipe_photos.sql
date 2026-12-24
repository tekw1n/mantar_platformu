-- Recipe photos of the right species, the ingredient label, and three recipes rewritten to match their photo.
-- Safe to run twice (MariaDB 10.4+ / MySQL 5.7+ / 8.0). Run it before or together with the new tarifler.php, which reads the new column.
--   mysql -u root mantar_db < database/migrations/20261224_recipe_photos.sql
SET NAMES utf8mb4;

SET @sql = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE taxa ADD COLUMN recipe_image_subject VARCHAR(120) NULL AFTER recipe_image_credit',
    'DO 0')
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taxa' AND COLUMN_NAME = 'recipe_image_subject');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE taxa SET recipe_title = 'Porçinili linguine', recipe_notes = 'Malzemeler: 300 g taze porçini, 250 g linguine, 1 soğan, 2 diş sarımsak, 2 yemek kaşığı tereyağı, 1 yemek kaşığı zeytinyağı, tuz, karabiber, taze maydanoz.
Hazırlık: Mantarları fırçayla temizleyin, sapın alt ucunu ve böceklenmiş yerleri kesin. İri dilimler halinde doğrayın.
Pişirme: Tereyağı ve zeytinyağında soğanı yumuşayana kadar 5 dakika kavurun, sarımsağı ekleyin. Mantarları ekleyip orta-yüksek ateşte 10-12 dakika, suyunu çekip hafif kızarana dek pişirin. Haşlanmış linguineyi ve bir kepçe haşlama suyunu ekleyip 1-2 dakika karıştırın. Maydanozu en son serpin.
Uyarılar: Mantar tamamen pişmeden yenmemelidir. Acı tadı olan, kesilince renk değiştiren veya gözenekleri kırmızımsı olan örnekleri kullanmayın; bunlar başka bir türe ait olabilir. Türün uzman tarafından doğrulanması şarttır.
Servis: Rendelenmiş sert peynir ve taze karabiberle servis edin.' WHERE scientific_name = 'Boletus edulis' AND edibility = 'edible';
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

-- White gills are the mark of the deadly Amanita species, so the recipe must not accept them.
UPDATE taxa SET recipe_notes = REPLACE(recipe_notes, 'Yalnızca beyaz, pembe veya çikolata', 'Yalnızca pembe veya çikolata') WHERE scientific_name = 'Agaricus campestris' AND edibility = 'edible';

-- Photos from Wikimedia Commons (scripts/download_taxa_images.php --recipes). A subject means the photo shows the ingredient, not the dish.
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/amanita-caesarea.jpg', recipe_image_credit = 'Yaqui — CC BY-SA 3.0 — Wikimedia Commons', recipe_image_subject = 'Sultan mantarı' WHERE scientific_name = 'Amanita caesarea' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/boletus-edulis.jpg', recipe_image_credit = 'McPig — CC BY 2.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Boletus edulis' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/cantharellus-cibarius.jpg', recipe_image_credit = 'Arnaud 25 — CC BY-SA 3.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Cantharellus cibarius' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/agaricus-campestris.jpg', recipe_image_credit = 'Andreas Kunze — CC BY-SA 3.0 — Wikimedia Commons', recipe_image_subject = 'Çayır mantarı' WHERE scientific_name = 'Agaricus campestris' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/lactarius-deliciosus.jpg', recipe_image_credit = 'AS Photography from Poland — CC BY 4.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Lactarius deliciosus' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/pleurotus-ostreatus.jpg', recipe_image_credit = '차차PD — CC BY 4.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Pleurotus ostreatus' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/morchella-esculenta.jpg', recipe_image_credit = 'Arnaud 25 — CC BY-SA 4.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Morchella esculenta' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/armillaria-mellea.jpg', recipe_image_credit = 'Dmitry Brant — CC BY-SA 4.0 — Wikimedia Commons', recipe_image_subject = NULL WHERE scientific_name = 'Armillaria mellea' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/terfezia-boudieri.jpg', recipe_image_credit = 'Thomas Pruß — CC BY-SA 3.0 — Wikimedia Commons', recipe_image_subject = 'Domalan (Terfezia cinsi, türü belirtilmemiş)' WHERE scientific_name = 'Terfezia boudieri' AND edibility = 'edible';
