USE technest;

INSERT INTO categories (id, name) VALUES
(1,'Audio'),
(2,'Accessories'),
(3,'Smart Devices');

INSERT INTO products (category_id, name, description, image, price_centavos, stock, is_active) VALUES
(1,'Pulse Wireless Earbuds','Compact earbuds with a pocket charging case.','assets/images/pulse-wireless-earbuds.svg',129900,25,1),
(1,'Boom Mini Speaker','Small portable speaker for your desk or bag.','assets/images/boom-mini-speaker.svg',89950,15,1),
(1,'Studio Over-Ear Headphones','Soft cushioned headphones for long study sessions.','assets/images/studio-over-ear-headphones.svg',219900,8,1),
(1,'Retro Pocket Radio','A discontinued pocket radio.','assets/images/retro-pocket-radio.svg',45000,5,0),
(2,'Braided USB-C Cable','Durable one-metre charging cable.','assets/images/braided-usb-c-cable.svg',12000,100,1),
(2,'Clip Cable Organizer','Keeps your desk cables tidy.','assets/images/clip-cable-organizer.svg',8550,60,1),
(2,'Glide Wireless Mouse','Quiet two-button mouse with scroll wheel.','assets/images/glide-wireless-mouse.svg',49900,30,1),
(2,'Tap Mechanical Keyboard','Compact keyboard with clicky keys.','assets/images/tap-mechanical-keyboard.svg',159900,0,1),
(2,'Lift Laptop Stand','Foldable aluminium stand for better posture.','assets/images/lift-laptop-stand.svg',69900,20,1),
(3,'Glow Smart Bulb','Dimmable bulb with adjustable colour.','assets/images/glow-smart-bulb.svg',34900,40,1),
(3,'Step Fitness Band','Tracks steps and shows the time.','assets/images/step-fitness-band.svg',99900,12,1),
(3,'Switch Smart Plug','Turn appliances on and off on a schedule.','assets/images/switch-smart-plug.svg',42500,3,1);
