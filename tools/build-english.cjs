const fs = require('fs');
const d = JSON.parse(fs.readFileSync('audit/source.json', 'utf8'));
const pages = {};
function page(id, title, content, description) { pages[id] = {pagetitle:title, menutitle:title, seotitle:title, longtitle:title, ...(content === undefined ? {} : {content}), description:description || `FLAZER: ${title.toLowerCase()}. Explore our corrugated cardboard and packaging business.`}; }
page(1,'Home',undefined,'Corrugated cardboard and packaging from FLAZER. Explore our products, manufacturing capabilities and services in Azerbaijan.');
page(6,'Products','<p>Explore our corrugated cardboard and packaging range. Contact us to discuss the packaging requirements for your product.</p>');
page(7,'About FLAZER');
page(8,'Services','<p>Our team helps you select the materials and packaging design for your product. Contact us to discuss your requirements.</p>');
page(9,'For customers');
page(10,'For suppliers','<p>We welcome enquiries from suppliers of paper, cardboard and materials used in corrugated packaging production.</p><p>Please contact us with information about your company and the materials you supply. Our team will discuss the next steps with you.</p>');
page(11,'News','');
pages[11].introtext='FLAZER company news';
page(12,'Contacts');
// No source policy exists. Do not invent a legal policy or data retention terms.
page(13,'Privacy policy');
page(14,'Supply agreements','<p>Dear customers and partners,</p><p>As part of preparations for the planned launch of production, we have started entering into raw material supply agreements for corrugated cardboard and packaging production.</p><p>To discuss cooperation, please contact our team using the enquiry form.</p>');
page(15,'Completion of construction','<p>Dear customers and partners,</p><p>We are pleased to announce that construction work at the production site has been completed.</p><p>Learn more about the history of our company on the <a href="[[~7]]">About FLAZER</a> page. For raw material supply enquiries, visit <a href="[[~10]]">For suppliers</a>.</p>'+[1,2,3,4,5,7].map(n=>`<p><a href="assets/uploads/news_img/m${n}.jpg" data-fancybox="gallery"><img src="assets/uploads/news_img/m${n}.jpg" alt="Construction of the FLAZER production site" loading="lazy"></a></p>`).join(''));
page(16,'Corrugated cardboard','<p>Corrugated cardboard is a lightweight packaging material made from flat liners and fluted layers. FLAZER produces three-layer and five-layer corrugated cardboard.</p><h2>Flute profiles</h2><ul><li><strong>E flute:</strong> micro-corrugated cardboard for compact packaging, complex shapes and printed presentation.</li><li><strong>B flute:</strong> suitable for packaging rigid containers and small boxes with complex designs.</li><li><strong>C flute:</strong> a widely used profile offering cushioning for heavier products.</li></ul><p>Contact us to discuss the material and flute profile for your packaging.</p>');
page(17,'Corrugated packaging','<p>Browse our corrugated packaging range and select a product to learn more. Contact our team to discuss your requirements.</p>');
page(18,'Reinforced vegetable tray','<p>A simple, durable design intended for heavier products. Suitable for transporting and storing vegetables and fruit.</p>');
page(20,'Search');
const products = {
23:['Pizza box (FEFCO 426)','A rectangular box with a lid locking mechanism. This packaging helps retain the freshness and temperature of baked goods and is suitable for pizza.'],
24:['Confectionery tray — economy','Versatile packaging for transport and presentation. Its simplified construction is intended for small, lightweight products that do not require additional structural strength.'],
25:['Confectionery tray — reinforced','Versatile packaging designed for transporting and presenting confectionery products.'],
26:['Poultry tray','Corrugated cardboard packaging with hydrophobic additives and ventilation openings. Intended for packing, storing and transporting poultry, other meat products, fruit and vegetables.'],
27:['Wrap-around tray (FEFCO 406)','Lightweight, self-assembling corrugated cardboard packaging that helps protect products against moisture and mechanical damage during delivery.'],
28:['Octabin','Durable corrugated cardboard transport packaging intended for storing and transporting heavy loads, including granular and powdered products.'],
29:['Box with lid (FEFCO 330)','A two-piece box consisting of a base and a removable lid. Suitable for footwear, souvenirs and gifts.'],
30:['Box with lid (FEFCO 471)','A low-profile, self-assembling box with a lid. Suitable for transporting bottles and jars.'],
31:['Box with lid (FEFCO 427)','A low-profile, self-assembling box with a lid. Suitable for transporting bottles and jars.']};
for(const [id,[title,text]] of Object.entries(products)) page(id,title,`<p>${text}</p>`);
page(5,'Page not found','<p>The page you requested could not be found.</p><p><a href="[[~1]]">Return to the home page</a> or use the site search to find the information you need.</p>');
const tvs = [];
const tvName = Object.fromEntries(d.site_tmplvars.map(t=>[t.name,t.id]));
function tv(id,name,value){tvs.push({contentid:String(id),tmplvarid:tvName[name],value:typeof value==='string'?value:JSON.stringify(value)});}
function rows(id,name){return JSON.parse(d.localizator_tmplvar_contentvalues.find(x=>x.contentid==id&&x.tmplvarid==tvName[name]&&x.key.toLowerCase()==='en').value);}
function blocks(items){return items.map(([title,desc],i)=>({MIGX_id:String(i+1),title,desc:`<p>${desc}</p>`}));}
tv(1,'baseSliderTitle','CORRUGATED PACKAGING <span>for your products</span>');
tv(1,'baseSliderBtn','Discuss your packaging needs');
tv(1,'baseSliderDesc','<ul><li>Tell us about the product you need to pack</li><li>Agree on the design and materials</li><li>Confirm your order</li><li>Receive your finished packaging</li></ul>');
const slider=rows(1,'baseSlider'); slider[1].title='Our production'; slider[1].link='7';tv(1,'baseSlider',slider);
tv(8,'serviceList',blocks([['Material selection','Our raw material suppliers offer paper and cardboard with different technical characteristics. We assess your packaging requirements to help select a suitable combination of materials.']]));
tv(9,'clientsStepTitle','How to place an order');
tv(9,'clientsStep',blocks([['1. Send an enquiry','Use the website form or contact us by phone to tell us what you need.'],['2. Confirm the details','Our sales team will contact you to discuss the product, packaging design and order requirements.'],['3. Agree on your order','Confirm the specifications, price and production schedule with our team.']]));
tv(9,'clientsList',blocks([['Payment','Payment is made to the company bank account against an invoice. Please confirm the payment terms with our sales team.'],['Production lead times','Lead times are calculated individually for each order. Contact us to discuss your requirements and schedule.']]));
for(const id of [1,7,8,9,10,12,14]) {tv(id,'formOn','1');tv(id,'formTitle','Have a question? Contact us');tv(id,'formDesc','Or call us:');}
const contacts=rows(12,'contactList');
contacts[0].title='Key contacts';contacts[0].desc='<h3 class="mb30">Contact our team</h3><div class="contacts__row"><div class="contacts__item"><p><strong>Eldar Alishakhban oglu Pashayev</strong> — Financial Director</p><p><a href="tel:+994503343387">+994 50 334 33 87</a></p></div><div class="contacts__item"><p><strong>Roman Alekseevich Eltyshev</strong> — Foreign Economic Activity Manager</p><p><a href="tel:+79822391339">+7 982 239 13 39</a></p></div><div class="contacts__item"><p><strong>Jamilya Salimovna Mikhaylova</strong> — Secretary</p><p><a href="tel:+994504374550">+994 50 437 45 50</a></p></div></div>';
contacts[1].title='Office contacts';contacts[1].desc='<p><a href="tel:+994502091187">+994 50 209 11 87</a><br><a href="mailto:info@flazer.az">info@flazer.az</a></p><p>12 B. Buniadova Street, Bakikhanov settlement, Baku, Azerbaijan, AZ1040</p><p>Monday–Friday: 09:00–18:00</p>';
contacts[2].title='Production location'; contacts[2].desc=contacts[2].desc.replaceAll('\\"','"').replaceAll('\\n','\n');tv(12,'contactList',contacts);
for(const id of [7]) {const original=d.localizator_content.find(x=>x.resource_id==id&&x.key.toLowerCase()==='en'); pages[id].content=original.content.replace(/\bFAZER\b/g,'FLAZER');}
for(const name of ['companyList','companyTab']) tv(7,name,rows(7,name).map(x=>({...x,title:x.title.replace(/\bFAZER\b/g,'FLAZER'),desc:x.desc.replace(/\bFAZER\b/g,'FLAZER')})));
tv(7,'companyTabTile','Production equipment');
for(const r of d.localizator_tmplvar_contentvalues.filter(x=>x.key==='az'&&['6','10'].includes(x.tmplvarid))) {
 const current=d.localizator_tmplvar_contentvalues.find(x=>x.contentid===r.contentid&&x.tmplvarid===r.tmplvarid&&x.key.toLowerCase()==='en');
 const file=r.value;
 if(!current || !fs.existsSync('local-site/'+current.value)) tvs.push({contentid:r.contentid,tmplvarid:r.tmplvarid,value:file});
}
const lexicon={loc_1:'FLAZER news',loc_3:'View',loc11:'Send an enquiry',loc_23:'Request a quote',loc_26:'Contact us',loc_32:'Call me now',loc_34:'Choose a convenient date and time for your callback',loc_search:'Search',loc_search_results:'Search results',loc_search_empty:'No results found. Try a different search term.'};
const payload={pages,tvs,lexicon};fs.writeFileSync('migrations/english-reference.json',JSON.stringify(payload,null,2));
console.log(`Prepared ${Object.keys(pages).length} pages, ${tvs.length} TV updates`);
