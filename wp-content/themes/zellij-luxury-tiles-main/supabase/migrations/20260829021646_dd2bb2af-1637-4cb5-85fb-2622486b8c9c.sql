insert into public.site_settings (key, value) values
('brand', '{"name":"Dar Zellij","tagline":"Authentic Moroccan Zellij","logo_url":"","logo_text":"DAR ZELLIJ"}'),
('hero', '{"eyebrow":"Handmade in Fez, Morocco","headline":"Authentic Moroccan Zellij, Made by Hand","subheadline":"Each tile is shaped from Fez clay, glazed by hand and chiselled by master maalems. No two are alike — and that is the point.","image_url":"/images/hero-riad.jpg","primary_label":"Shop Zellij","primary_href":"/shop","secondary_label":"Explore Collections","secondary_href":"/collections"}'),
('craft', '{"eyebrow":"The Craft","title":"Nine hands, one tile","body":"Zellij begins as grey clay from the plains outside Fez. It is kneaded, cut, sun-dried, fired, glazed, fired again, then hand-chiselled face-down into geometry by a maalem who learned the trade as a child. The process has barely changed in seven centuries.","image_1":"/images/craft-cutting.jpg","image_2":"/images/craft-kiln.jpg","steps":[{"title":"Clay preparation","text":"Grey Fez clay is washed, kneaded and pressed into rough squares."},{"title":"Hand cutting","text":"Fired tiles are chiselled face-down with a menqach into precise shapes."},{"title":"Glazing","text":"Mineral glazes are applied by hand, giving each tile its living depth."},{"title":"Kiln firing","text":"Olive-pit fired kilns bring irregular, beautiful colour variation."},{"title":"Assembly","text":"Pieces are laid face-down into geometric panels before setting."}]}'),
('custom', '{"title":"Custom Zellij for larger projects","body":"Bespoke colours, patterns, sizes and formats for hotels, restaurants, residences and interior design studios. Our studio works directly with the workshop in Fez.","image_url":"/images/custom-project.jpg","cta_label":"Request a Custom Project","cta_href":"/custom"}'),
('newsletter', '{"title":"Discover New Zellij Collections","body":"New colours, workshop stories and project features. Once a month, never more.","button_label":"Subscribe"}'),
('why', '{"title":"Why our Zellij","items":[{"icon":"hand","title":"Handmade in Morocco","text":"Cut and glazed by maalems in Fez."},{"icon":"heritage","title":"Traditional craftsmanship","text":"Seven centuries of unbroken technique."},{"icon":"variation","title":"Natural variation","text":"Shade and surface shift tile to tile."},{"icon":"materials","title":"Authentic materials","text":"Local clay, mineral glazes, olive-pit kilns."},{"icon":"ship","title":"Worldwide shipping","text":"Crated and delivered to 40+ countries."},{"icon":"design","title":"Design assistance","text":"Free layout and quantity guidance."}]}'),
('contact', '{"email":"studio@darzellij.com","phone":"+212 5 35 00 00 00","whatsapp":"+212 6 00 00 00 00","address":"12 Derb el Miter, Fez Medina, Morocco","hours":"Mon–Fri, 9:00–18:00 GMT+1","map_note":"Studio visits by appointment."}'),
('social', '{"instagram":"https://instagram.com","pinterest":"https://pinterest.com","facebook":"https://facebook.com","linkedin":"https://linkedin.com"}'),
('footer', '{"about":"Dar Zellij works directly with master craftsmen in Fez to bring authentic handmade Moroccan zellij to homes and projects worldwide.","copyright":"© Dar Zellij. Handmade in Morocco.","payment_note":"Secure payments · Visa · Mastercard · Amex · PayPal"}'),
('shipping', '{"title":"Shipping","body":"Orders are crated and dispatched from Fez within 5–10 working days. Express air freight and sea freight available for large projects. Duties and taxes are calculated at checkout for the EU, UK, US and Canada."}'),
('returns', '{"title":"Returns","body":"Unused, uncut tiles may be returned within 30 days of delivery in their original crates. Custom orders and cut-to-order panels are non-returnable. Contact the studio before shipping anything back."}'),
('policies', '{"privacy":"We collect only what we need to process your order and answer your enquiry. We never sell your data.","terms":"All sales are subject to our standard trading terms. Handmade tiles vary in shade, size and surface; variation is not a defect.","installation":"Zellij should be set by an experienced tiler using a flexible adhesive, with tight joints of 1–2mm. Seal unglazed edges before grouting. Order 15% extra for cuts and breakage.","care":"Clean with warm water and a pH-neutral soap. Avoid bleach, acids and abrasive pads. Reseal cement grout annually in wet areas."}'),
('variation', '{"title":"The beauty of natural variation","body":"Handmade zellij is never uniform. That is what separates it from machine-made tile.","items":[{"title":"Shade","text":"Glaze pools and thins across each tile, so colour shifts within a single batch."},{"title":"Surface","text":"Gentle waves and dimples catch light differently across a wall."},{"title":"Texture","text":"Slight pitting and crazing appear in the glaze as it cools."},{"title":"Edges","text":"Hand-chiselled edges are slightly irregular by design."},{"title":"Glaze","text":"Mineral glazes react in the kiln, producing depth no printed tile can copy."},{"title":"Thickness","text":"Tiles vary by 1–3mm; an experienced tiler builds this into the bed."}]}'),
('trade', '{"title":"Trade Program","body":"For architects, interior designers, contractors, hotels, restaurants and developers. Trade pricing, sampling support, lead-time planning and dedicated project management.","benefits":["Tiered trade pricing","Complimentary sample boxes","Dedicated project manager","CAD and layout support","Priority production slots","Freight and logistics handling"],"cta_label":"Apply for a Trade Account"}'),
('story', '{"title":"Our Story","body":"Dar Zellij began in a small workshop in the Fez medina, where a handful of maalems still cut tile the way their grandfathers did. We built the studio to give that work a route to the world — without diluting it. We buy directly, pay fairly, and refuse to substitute machine-pressed tile for handmade zellij.","image_url":"/images/craft-cutting.jpg"}');

insert into public.taxonomies (type, slug, name, description, image_url, hex, featured, sort_order) values
('category','square-zellij','Square Zellij','Classic 10×10 and 5×5 handmade squares.','/images/cat-square.jpg',null,true,1),
('category','rectangular-zellij','Rectangular Zellij','Bejmat brick formats for floors and walls.','/images/cat-rectangle.jpg',null,true,2),
('category','hexagonal-zellij','Hexagonal Zellij','Honeycomb geometry in glazed colour.','/images/cat-hexagon.jpg',null,true,3),
('category','star-cross','Star & Cross','The classic khatam interlock.','/images/cat-star.jpg',null,true,4),
('category','mosaic','Mosaic','Assembled geometric panels.','/images/cat-mosaic.jpg',null,true,5),
('category','borders','Borders','Ornamental bands and friezes.','/images/cat-border.jpg',null,true,6),
('category','decorative-pieces','Decorative Pieces','Fountains, niches and accents.','/images/insp-bathroom.jpg',null,false,7),
('category','custom-zellij','Custom Designs','Made to your drawing.','/images/custom-project.jpg',null,true,8),
('collection','classic-moroccan','Classic Moroccan','Ivory, green and ochre in traditional geometry.','/images/cat-star.jpg',null,true,1),
('collection','mediterranean-blue','Mediterranean Blue','Sea blues and aqua glazes.','/images/prod-blue.jpg',null,true,2),
('collection','earth-terracotta','Earth & Terracotta','Warm clay tones and unglazed bejmat.','/images/prod-terracotta.jpg',null,true,3),
('collection','sage-olive','Sage & Olive','Soft greens for calm interiors.','/images/prod-olive.jpg',null,true,4),
('collection','modern-neutral','Modern Neutral','Ivory, cream and sand.','/images/cat-square.jpg',null,true,5),
('color','white','White',null,null,'#f7f5f0',true,1),
('color','ivory','Ivory',null,null,'#f2e9d8',true,2),
('color','beige','Beige',null,null,'#ddc9a8',true,3),
('color','terracotta','Terracotta',null,null,'#c4654a',true,4),
('color','green','Green',null,null,'#4a6741',true,5),
('color','olive','Olive',null,null,'#87a878',true,6),
('color','blue','Blue',null,null,'#2d6e8e',true,7),
('color','aqua','Aqua',null,null,'#7fb7bd',true,8),
('color','black','Black',null,null,'#2b2724',true,9),
('color','brown','Brown',null,null,'#8b5e3c',true,10),
('color','blush','Blush',null,null,'#e0b3a5',true,11),
('pattern','star-cross','Star & Cross',null,'/images/cat-star.jpg',null,true,1),
('pattern','herringbone','Herringbone',null,'/images/cat-rectangle.jpg',null,true,2),
('pattern','honeycomb','Honeycomb',null,'/images/cat-hexagon.jpg',null,true,3),
('pattern','geometric-mosaic','Geometric Mosaic',null,'/images/cat-mosaic.jpg',null,true,4),
('pattern','plain-field','Plain Field',null,'/images/cat-square.jpg',null,false,5),
('shape','square','Square',null,null,null,false,1),
('shape','rectangle','Rectangle',null,null,null,false,2),
('shape','hexagon','Hexagon',null,null,null,false,3),
('shape','star','Star',null,null,null,false,4),
('finish','glossy','Glossy',null,null,null,false,1),
('finish','matte','Matte',null,null,null,false,2),
('finish','unglazed','Unglazed',null,null,null,false,3);

insert into public.products (slug,name,short_description,description,price,sale_price,sample_price,unit,sku,stock,featured,best_seller,images,specs,installation,care,sort_order) values
('ivory-square-zellij-10','Ivory Square Zellij 10×10','Hand-cut ivory squares with soft glaze pooling.','Our most requested format. Fez clay, hand-glazed in a warm ivory that shifts from cream to bone across a single wall. Fired in olive-pit kilns, chiselled by hand, and sorted by the workshop before crating.',148.00,null,12.00,'per m²','ZL-SQ-IVR-10',420,true,true,'["/images/cat-square.jpg","/images/craft-cutting.jpg","/images/insp-kitchen.jpg"]','[{"label":"Material","value":"Fired Fez clay, mineral glaze"},{"label":"Nominal size","value":"10 × 10 × 1.2 cm"},{"label":"Coverage","value":"≈ 100 tiles per m²"},{"label":"Finish","value":"Glossy"},{"label":"Application","value":"Interior wall, splashback, light-traffic floor"}]','Set with a flexible white adhesive and 1–2mm joints. Order 15% extra for cuts.','Warm water and pH-neutral soap. No bleach or abrasives.',1),
('terracotta-square-zellij-10','Terracotta Square Zellij 10×10','Warm clay glaze with rich tonal movement.','A deep, sun-warmed terracotta that reads orange in daylight and russet at dusk. Beautiful across full walls and fireplace surrounds.',158.00,139.00,12.00,'per m²','ZL-SQ-TER-10',260,true,true,'["/images/prod-terracotta.jpg","/images/insp-bathroom.jpg","/images/craft-kiln.jpg"]','[{"label":"Material","value":"Fired Fez clay, mineral glaze"},{"label":"Nominal size","value":"10 × 10 × 1.2 cm"},{"label":"Coverage","value":"≈ 100 tiles per m²"},{"label":"Finish","value":"Glossy"}]','Set with a flexible adhesive and tight joints.','Warm water and pH-neutral soap.',2),
('olive-square-zellij-10','Olive Square Zellij 10×10','Muted olive green with a living surface.','A quiet, herbal green that sits beautifully with oak, brass and lime plaster.',158.00,null,12.00,'per m²','ZL-SQ-OLV-10',310,true,false,'["/images/prod-olive.jpg","/images/insp-kitchen.jpg"]','[{"label":"Nominal size","value":"10 × 10 × 1.2 cm"},{"label":"Coverage","value":"≈ 100 tiles per m²"},{"label":"Finish","value":"Glossy"}]','Set with a flexible adhesive and tight joints.','Warm water and pH-neutral soap.',3),
('zellij-blue-square-10','Zellij Blue Square 10×10','The classic Moroccan blue, glazed by hand.','Fez blue, layered and translucent. Depth changes with every angle of light.',162.00,null,12.00,'per m²','ZL-SQ-BLU-10',280,true,true,'["/images/prod-blue.jpg","/images/cat-mosaic.jpg"]','[{"label":"Nominal size","value":"10 × 10 × 1.2 cm"},{"label":"Finish","value":"Glossy"}]','Set with a flexible adhesive.','Warm water and pH-neutral soap.',4),
('terracotta-bejmat','Terracotta Bejmat Brick','Rectangular floor brick, unglazed clay.','The traditional Moroccan floor brick. Unglazed, dense and warm underfoot, laid in herringbone or stack bond.',132.00,null,10.00,'per m²','ZL-RC-TER-BJ',540,true,false,'["/images/cat-rectangle.jpg","/images/insp-bathroom.jpg"]','[{"label":"Nominal size","value":"15 × 5 × 1.5 cm"},{"label":"Coverage","value":"≈ 130 tiles per m²"},{"label":"Finish","value":"Unglazed"}]','Seal before grouting. Suitable for floors.','Reseal annually with a natural stone sealer.',5),
('sage-hexagon-zellij','Sage Hexagon Zellij','Honeycomb geometry in soft sage.','Hand-cut hexagons with gently irregular edges, glazed in a pale sage that keeps rooms bright.',176.00,null,12.00,'per m²','ZL-HX-SGE',190,true,false,'["/images/cat-hexagon.jpg","/images/insp-kitchen.jpg"]','[{"label":"Nominal size","value":"10 cm across flats"},{"label":"Finish","value":"Glossy"}]','Set with a flexible adhesive and 1mm joints.','Warm water and pH-neutral soap.',6),
('star-cross-green-ivory','Star & Cross — Green & Ivory','The khatam interlock, cut by hand.','Twelve-point stars interlocking with ivory crosses. Supplied loose or pre-assembled on mesh.',214.00,null,15.00,'per m²','ZL-ST-GRN',120,true,true,'["/images/cat-star.jpg","/images/insp-restaurant.jpg"]','[{"label":"Repeat","value":"Star 10cm point-to-point"},{"label":"Finish","value":"Glossy"}]','Best set by an experienced tiler working from the centre out.','Warm water and pH-neutral soap.',7),
('mosaic-panel-blue-ochre','Mosaic Panel — Blue & Ochre','Assembled geometric panel, made to size.','A full zellij panel cut and assembled face-down in the workshop, then delivered ready to set. Sizes made to your drawing.',420.00,null,25.00,'per panel','ZL-MS-BLO',40,true,false,'["/images/cat-mosaic.jpg","/images/hero-riad.jpg"]','[{"label":"Standard panel","value":"100 × 100 cm"},{"label":"Lead time","value":"4–6 weeks"}]','Panels are set as a unit. Professional installation recommended.','Warm water and pH-neutral soap.',8),
('olive-border-frieze','Olive Border Frieze','Ornamental band for wall borders.','A narrow decorative frieze to cap wainscoting, frame arches or edge a splashback.',86.00,null,8.00,'per linear m','ZL-BR-OLV',300,false,false,'["/images/cat-border.jpg"]','[{"label":"Nominal size","value":"20 × 5 cm"},{"label":"Finish","value":"Matte"}]','Set flush with the field tile.','Warm water and pH-neutral soap.',9),
('white-square-zellij-5','White Square Zellij 5×5','Small-format white with fine crazing.','A crisp white micro-square. Ideal for tight radii, niches and detailed inlays.',168.00,null,12.00,'per m²','ZL-SQ-WHT-05',350,false,true,'["/images/cat-square.jpg","/images/insp-kitchen.jpg"]','[{"label":"Nominal size","value":"5 × 5 × 1.2 cm"},{"label":"Coverage","value":"≈ 400 tiles per m²"},{"label":"Finish","value":"Glossy"}]','Set with a flexible white adhesive.','Warm water and pH-neutral soap.',10);

-- link taxonomies
insert into public.product_taxonomies (product_id, taxonomy_id)
select p.id, t.id from public.products p join public.taxonomies t on true
where (p.slug='ivory-square-zellij-10' and (t.type,t.slug) in (('category','square-zellij'),('collection','modern-neutral'),('collection','classic-moroccan'),('color','ivory'),('pattern','plain-field'),('shape','square'),('finish','glossy')))
or (p.slug='terracotta-square-zellij-10' and (t.type,t.slug) in (('category','square-zellij'),('collection','earth-terracotta'),('color','terracotta'),('pattern','plain-field'),('shape','square'),('finish','glossy')))
or (p.slug='olive-square-zellij-10' and (t.type,t.slug) in (('category','square-zellij'),('collection','sage-olive'),('color','olive'),('pattern','plain-field'),('shape','square'),('finish','glossy')))
or (p.slug='zellij-blue-square-10' and (t.type,t.slug) in (('category','square-zellij'),('collection','mediterranean-blue'),('color','blue'),('pattern','plain-field'),('shape','square'),('finish','glossy')))
or (p.slug='terracotta-bejmat' and (t.type,t.slug) in (('category','rectangular-zellij'),('collection','earth-terracotta'),('color','terracotta'),('pattern','herringbone'),('shape','rectangle'),('finish','unglazed')))
or (p.slug='sage-hexagon-zellij' and (t.type,t.slug) in (('category','hexagonal-zellij'),('collection','sage-olive'),('color','olive'),('pattern','honeycomb'),('shape','hexagon'),('finish','glossy')))
or (p.slug='star-cross-green-ivory' and (t.type,t.slug) in (('category','star-cross'),('collection','classic-moroccan'),('color','green'),('pattern','star-cross'),('shape','star'),('finish','glossy')))
or (p.slug='mosaic-panel-blue-ochre' and (t.type,t.slug) in (('category','mosaic'),('collection','mediterranean-blue'),('color','blue'),('pattern','geometric-mosaic'),('shape','square'),('finish','glossy')))
or (p.slug='olive-border-frieze' and (t.type,t.slug) in (('category','borders'),('collection','sage-olive'),('color','olive'),('pattern','geometric-mosaic'),('shape','rectangle'),('finish','matte')))
or (p.slug='white-square-zellij-5' and (t.type,t.slug) in (('category','square-zellij'),('collection','modern-neutral'),('color','white'),('pattern','plain-field'),('shape','square'),('finish','glossy')));

-- variants
insert into public.product_variants (product_id, option_type, value, hex, price_delta, sort_order)
select p.id, v.option_type, v.value, v.hex, v.price_delta, v.sort_order
from public.products p
cross join (values
  ('Colour','Ivory','#f2e9d8',0::numeric,1),
  ('Colour','White','#f7f5f0',0,2),
  ('Colour','Terracotta','#c4654a',6,3),
  ('Colour','Olive','#87a878',6,4),
  ('Colour','Zellij Blue','#2d6e8e',10,5),
  ('Size','10 × 10 cm',null,0,1),
  ('Size','5 × 5 cm',null,14,2),
  ('Size','15 × 5 cm (bejmat)',null,-8,3),
  ('Finish','Glossy',null,0,1),
  ('Finish','Matte',null,4,2)
) as v(option_type,value,hex,price_delta,sort_order)
where p.slug in ('ivory-square-zellij-10','terracotta-square-zellij-10','olive-square-zellij-10','zellij-blue-square-10','white-square-zellij-5');

insert into public.projects (slug,title,location,description,image_url,gallery,featured,sort_order) values
('sage-kitchen-lisbon','Sage Kitchen','Lisbon, Portugal','A full-height sage hexagon splashback against white oak and unlacquered brass.','/images/insp-kitchen.jpg','["/images/insp-kitchen.jpg","/images/cat-hexagon.jpg"]',true,1),
('terracotta-hammam','Terracotta Bathroom','Marrakech, Morocco','Terracotta zellij wainscoting with a hand-carved border and tadelakt basin.','/images/insp-bathroom.jpg','["/images/insp-bathroom.jpg","/images/prod-terracotta.jpg"]',true,2),
('green-restaurant-paris','Emerald Restaurant Bar','Paris, France','A green zellij bar front and arch, lit with brass lanterns.','/images/insp-restaurant.jpg','["/images/insp-restaurant.jpg","/images/cat-star.jpg"]',true,3),
('riad-courtyard-fez','Riad Courtyard Fountain','Fez, Morocco','A star and cross fountain wall in the original palette.','/images/hero-riad.jpg','["/images/hero-riad.jpg","/images/cat-mosaic.jpg"]',true,4);

insert into public.posts (slug,title,excerpt,body,cover_url,category,author) values
('how-zellij-is-made','How Zellij Is Actually Made','From grey Fez clay to a finished geometric panel, step by step.','Zellij is one of the last building crafts still made almost entirely by hand...

The clay is dug outside Fez, washed and kneaded, then pressed into rough squares and dried in the sun. After a first firing the tiles are glazed and fired again. Only then does the maalem begin: working face-down with a sharpened menqach, he chisels each tile into the shape the pattern demands.

A single square metre of star and cross can take a full day.','/images/craft-cutting.jpg','Craftsmanship','Dar Zellij Studio'),
('choosing-zellij-colours','Choosing Zellij Colours for Your Room','Why ivory reads warm in the north and cool in the south.','Glaze reacts to light. In north-facing rooms, warm ivories and terracottas hold the space together...','/images/prod-terracotta.jpg','Design','Dar Zellij Studio'),
('installing-zellij','Installing Zellij: A Guide for Tilers','Joint widths, adhesives, sealing and the 15% rule.','Zellij is not a modern rectified tile and should not be set like one...','/images/cat-square.jpg','Installation','Dar Zellij Studio'),
('caring-for-zellij','Caring for Handmade Zellij','Everyday maintenance that keeps glaze alive for decades.','Handmade glaze is durable but not indestructible...','/images/insp-bathroom.jpg','Maintenance','Dar Zellij Studio');

insert into public.testimonials (author, role, location, quote, rating, sort_order) values
('Camille Roux','Interior Designer','Paris, France','The tiles arrived perfectly crated and the shade variation is exactly what we hoped for. Our client''s kitchen looks like it has been there for fifty years.',5,1),
('Youssef Benali','Hotel Developer','Marrakech, Morocco','We tiled 400m² of a boutique hotel. Lead times held, the colour matched the sample, and the studio handled freight without drama.',5,2),
('Sarah Whitfield','Homeowner','Brooklyn, USA','I ordered samples first, which sold me instantly. The glaze depth is nothing like the machine-made zellige look-alikes.',5,3),
('Lars Jensen','Architect','Copenhagen, Denmark','Excellent technical drawings and honest advice on quantities. Rare in this trade.',5,4);