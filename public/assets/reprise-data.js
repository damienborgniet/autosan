/* Autosan — données du formulaire de reprise : marques, modèles, pays, drapeaux.
   Format des marques : « Marque|modèle,modèle,… » (une marque par ligne).
   Les marques de la liste POPULAIRES sont affichées en tête, les autres par ordre alphabétique. */
(function () {
  'use strict';

  var POPULAIRES = ['Volkswagen', 'Renault', 'Peugeot', 'Citroën', 'Audi', 'BMW', 'Mercedes-Benz', 'Opel', 'Ford', 'Toyota', 'Volvo', 'Skoda', 'Fiat', 'Dacia', 'Seat', 'Hyundai', 'Kia', 'Nissan', 'Mini', 'Tesla'];

  var BRANDS = [
    'Abarth|500,595,695,124 Spider,Punto Evo,Grande Punto',
    'Aiways|U5,U6',
    'Aixam|City,Coupé,Crossline,Crossover,D-Truck,GTO,Minauto,Scouty',
    'Alfa Romeo|147,156,159,166,Brera,Giulia,Giulietta,GT,GTV,Junior,MiTo,Spider,Stelvio,Tonale,4C,8C',
    'Alpine|A110,A290',
    'Aston Martin|DB11,DB12,DBS,DBX,Rapide,Vanquish,Vantage,Valhalla',
    'Audi|A1,A2,A3,A4,A4 Allroad,A5,A6,A6 Allroad,A7,A8,e-tron,e-tron GT,Q2,Q3,Q4 e-tron,Q5,Q6 e-tron,Q7,Q8,Q8 e-tron,R8,RS3,RS4,RS5,RS6,RS7,RS Q3,RS Q8,S3,S4,S5,S6,S7,S8,SQ5,SQ7,SQ8,TT,TTS,80,100',
    'Bentley|Arnage,Bentayga,Continental GT,Continental GTC,Flying Spur,Mulsanne',
    'BMW|Série 1,Série 2,Série 2 Active Tourer,Série 2 Gran Coupé,Série 3,Série 4,Série 5,Série 6,Série 7,Série 8,i3,i4,i5,i7,i8,iX,iX1,iX2,iX3,X1,X2,X3,X4,X5,X6,X7,XM,Z3,Z4,Z8,M2,M3,M4,M5,M6,M8',
    'Bugatti|Veyron,Chiron,Divo',
    'BYD|Atto 2,Atto 3,Dolphin,Dolphin Surf,Han,Seal,Seal U,Sealion 7,Tang,Seagull',
    'Cadillac|ATS,CTS,Escalade,Lyriq,SRX,XT4,XT5,XT6',
    'Chery|Tiggo 4,Tiggo 7,Tiggo 8',
    'Chevrolet|Aveo,Camaro,Captiva,Corvette,Cruze,Epica,Kalos,Lacetti,Matiz,Orlando,Spark,Trax,Silverado,Tahoe,Bolt',
    'Chrysler|300C,Grand Voyager,PT Cruiser,Sebring,Voyager,Pacifica,Crossfire',
    'Citroën|2CV,AMI,Berlingo,C-Crosser,C-Elysée,C1,C2,C3,C3 Aircross,C3 Picasso,C4,C4 Cactus,C4 Picasso,C4 X,C5,C5 Aircross,C5 X,C6,C8,DS3,DS4,DS5,E-C4,E-Berlingo,Jumper,Jumpy,Nemo,SpaceTourer,Saxo,Xantia,Xsara,Xsara Picasso,ZX',
    'Cupra|Ateca,Born,Formentor,Leon,Tavascan,Terramar',
    'Dacia|Dokker,Duster,Jogger,Lodgy,Logan,Logan MCV,Sandero,Sandero Stepway,Solenza,Spring,Bigster',
    'Daewoo|Kalos,Lacetti,Lanos,Matiz,Nubira,Tacuma',
    'Daihatsu|Charade,Cuore,Copen,Materia,Sirion,Terios,YRV',
    'Denza|D9,N7,Z9 GT',
    'DFSK|Fengon 500,Fengon 580,Glory 500,Glory 580,Seres 3',
    'DR|DR 3.0,DR 4.0,DR 5.0,DR 6.0,DR 7.0,EVO 3,EVO 5,Sportequipe 5',
    'Dodge|Caliber,Challenger,Charger,Durango,Journey,Nitro,RAM,Viper',
    'Dongfeng|Box,Forthing T5,Forthing Friday',
    'DS Automobiles|DS 3,DS 3 Crossback,DS 4,DS 5,DS 7,DS 7 Crossback,DS 9',
    'Ferrari|296 GTB,296 GTS,458,488,812,California,F8,GTC4Lusso,Portofino,Purosangue,Roma,SF90,F12,FF,599,360,355',
    'Fiat|500,500C,500e,500L,500X,600,Barchetta,Bravo,Croma,Dobló,Ducato,Fiorino,Freemont,Grande Panda,Grande Punto,Idea,Linea,Multipla,Panda,Punto,Punto Evo,Qubo,Scudo,Sedici,Stilo,Talento,Tipo,Ulysse,Doblo Cargo,E-Ducato,E-Scudo',
    'Fisker|Ocean',
    'Ford|B-Max,C-Max,EcoSport,Edge,Explorer,F-150,Fiesta,Focus,Focus C-Max,Fusion,Galaxy,Grand C-Max,Ka,Ka+,Kuga,Maverick,Mondeo,Mustang,Mustang Mach-E,Puma,Ranger,S-Max,Tourneo Connect,Tourneo Courier,Tourneo Custom,Transit,Transit Connect,Transit Courier,Transit Custom,E-Transit,E-Transit Custom,Capri,Escort,Probe,Scorpio,Sierra,Orion,Cougar,Streetka',
    'Geely|Coolray,Emgrand,Monjaro,EX5,Geometry C',
    'GWM Ora|Funky Cat,Ora 03,Ora 07,Ballet Cat',
    'Great Wall|Steed,Hover,Voleex',
    'Hongqi|E-HS9,E-QM5,H5,H9',
    'Honda|Accord,Civic,Civic Type R,CR-V,CR-Z,e,e:Ny1,FR-V,HR-V,Insight,Jazz,Legend,NSX,Prelude,S2000,ZR-V,Stream',
    'Hummer|H2,H3,EV',
    'Hyundai|Atos,Bayon,Coupé,Getz,i10,i20,i30,i30 N,i40,ix20,ix35,ix55,Ioniq,Ioniq 5,Ioniq 6,Ioniq 9,Kona,Kona Electric,Matrix,Nexo,Santa Fe,Santa Fe Hybrid,Sonata,Staria,Terracan,Trajet,Tucson,Veloster,H-1,H350,Inster',
    'Infiniti|EX,FX,G,M,Q30,Q50,Q60,Q70,QX30,QX50,QX70',
    'Isuzu|D-Max,Trooper,N-Series',
    'Iveco|Daily,Eurocargo,S-Way,Massif,eDaily,Stralis,Trakker',
    'Jaecoo|J5,J7,J7 PHEV',
    'Jaguar|E-Pace,E-Type,F-Pace,F-Type,I-Pace,S-Type,X-Type,XE,XF,XJ,XK,XJS',
    'Jeep|Avenger,Cherokee,Commander,Compass,Gladiator,Grand Cherokee,Patriot,Renegade,Wrangler,Wagoneer',
    'Kia|Carens,Ceed,Ceed SW,Cee’d,EV3,EV4,EV5,EV6,EV9,Magentis,Niro,Niro EV,Optima,Picanto,ProCeed,Rio,Sorento,Soul,Soul EV,Sportage,Stinger,Stonic,Venga,XCeed',
    'KGM|Actyon,Korando,Musso,Rexton,Tivoli,Torres,Torres EVX,Grand Musso',
    'KTM|X-Bow',
    'Lada|Granta,Kalina,Niva,Niva Legend,Priora,Vesta,2107',
    'Lamborghini|Aventador,Countach,Gallardo,Huracán,Murciélago,Revuelto,Urus,Diablo',
    'Lancia|Delta,Flavia,Lybra,Musa,Phedra,Thesis,Voyager,Ypsilon,Y10',
    'Land Rover|Defender,Discovery,Discovery Sport,Freelander,Range Rover,Range Rover Evoque,Range Rover Sport,Range Rover Velar',
    'Leapmotor|C10,T03,B10',
    'Lexus|CT,ES,GS,IS,LBX,LC,LFA,LM,LS,NX,RC,RX,RZ,SC,UX',
    'Ligier|Ixo,JS 50,JS 60,JS RC,Myli,Nova,Pulse',
    'Lotus|Eletre,Elise,Emira,Evija,Evora,Exige,Esprit,Emeya',
    'Lynk & Co|01,02,03,05,08,09',
    'Mahindra|Goa,KUV100,Pik-Up,Scorpio,XUV500',
    'MAN|TGE,TGL,TGM,TGS,TGX,eTGE',
    'Maserati|3200 GT,Ghibli,GranCabrio,GranSport,GranTurismo,Grecale,Levante,MC20,Quattroporte,Spyder',
    'Maxus|Deliver 7,Deliver 9,eDeliver 3,eDeliver 7,eDeliver 9,Mifa 9,T60,Euniq 5,Euniq 6',
    'Mazda|2,3,5,6,121,323,626,BT-50,CX-3,CX-30,CX-5,CX-60,CX-7,CX-80,CX-9,MX-30,MX-5,MPV,Premacy,RX-7,RX-8,Tribute,Demio,323F',
    'McLaren|540C,570S,600LT,650S,675LT,720S,750S,765LT,Artura,GT,P1,Senna',
    'Mercedes-Benz|Classe A,Classe B,Classe C,Classe CLA,Classe CLK,Classe CLS,Classe E,Classe G,Classe GLA,Classe GLB,Classe GLC,Classe GLE,Classe GLK,Classe GLS,Classe R,Classe S,Classe V,Classe X,Citan,CLC,EQA,EQB,EQC,EQE,EQS,EQV,eSprinter,eVito,GT,AMG GT,ML,SL,SLC,SLK,SLS,Sprinter,Vaneo,Viano,Vito,Marco Polo,Maybach,190,Classe M',
    'MG|3,4,5,EHS,HS,Marvel R,MG ZS,ZS EV,Cyberster,MG7,TF,ZR,ZT,MGF',
    'Microcar|Dué,Flex,M.Go,MC1,MC2,Virgo',
    'Mini|Cabrio,Clubman,Cooper,Cooper S,Countryman,John Cooper Works,One,Paceman,Aceman,Coupé,Roadster,Electric',
    'Mitsubishi|ASX,Colt,Eclipse Cross,Galant,Grandis,i-MiEV,L200,Lancer,Outlander,Pajero,Pajero Pinin,Space Star,Carisma,3000 GT,Canter,Fuso',
    'Morgan|4/4,Plus 4,Plus 6,Plus Four,Roadster,3 Wheeler,Aero 8',
    'Nio|ET5,ET7,EL6,EL7,EL8',
    'Nissan|350Z,370Z,Almera,Ariya,Cube,e-NV200,Evalia,GT-R,Interstar,Juke,Kubistar,Leaf,Micra,Murano,Navara,Note,NP300,NV200,NV250,NV300,NV400,Pathfinder,Patrol,Pixo,Primastar,Primera,Pulsar,Qashqai,Qashqai+2,Skyline,Terrano,Townstar,Tiida,X-Trail,Z,Primastar Combi,Cabstar',
    'Omoda|Omoda 5,Omoda 9',
    'Opel|Adam,Agila,Ampera,Antara,Astra,Astra Sports Tourer,Cascada,Combo,Combo-e Life,Corsa,Corsa-e,Crossland,Crossland X,Frontera,Grandland,Grandland X,GT,Insignia,Insignia Sports Tourer,Karl,Meriva,Mokka,Mokka-e,Movano,Movano-e,Omega,Signum,Speedster,Tigra,Vectra,Vivaro,Vivaro-e,Zafira,Zafira Life,Zafira Tourer,Rocks-e,Kadett,Manta,Calibra,Campo,Monterey,Sintra,Combo Cargo',
    'Pagani|Huayra,Zonda,Utopia',
    'Peugeot|104,106,107,108,205,206,206+,207,208,306,307,308,309,405,406,407,408,508,605,607,806,807,1007,2008,3008,4007,4008,5008,Bipper,Boxer,Expert,e-Boxer,e-Expert,e-Partner,e-Rifter,e-Traveller,iOn,Partner,Rifter,RCZ,Traveller,Landtrek,E-208,E-2008,E-308,E-3008,E-5008,E-408',
    'Piaggio|Porter,Porter NP6,Ape,MP3',
    'Polestar|1,2,3,4,5,6',
    'Pontiac|Firebird,GTO,Trans Am,Solstice',
    'Porsche|718 Boxster,718 Cayman,911,918 Spyder,924,928,944,968,Boxster,Carrera GT,Cayenne,Cayman,Macan,Macan Electric,Panamera,Taycan,Cayenne Coupé',
    'Ram|1500,2500,3500,ProMaster,TRX',
    'Renault|Alaskan,Arkana,Austral,Avantime,Captur,Clio,Duster,Espace,Express,Fluence,Grand Espace,Grand Scénic,Kadjar,Kangoo,Koleos,Laguna,Latitude,Master,Mégane,Mégane E-Tech,Modus,R4,R5,Rafale,Safrane,Scénic,Scénic E-Tech,Symbioz,Talisman,Trafic,Twingo,Twizy,Vel Satis,Wind,Zoe,4 E-Tech,5 E-Tech,Kangoo E-Tech,Master E-Tech,Trafic E-Tech,Mégane Scénic,Clio Campus,Express Van,Fuego,R19,R21,R25',
    'Renault Trucks|D,D Wide,Master,T,C,K,Trafic',
    'Rolls-Royce|Cullinan,Dawn,Ghost,Phantom,Silver Shadow,Spectre,Wraith,Silver Spirit',
    'Rover|25,45,75,200,400,600,Streetwise,Mini',
    'Saab|9-3,9-5,9-2X,9-7X,900,9000',
    'Seat|Alhambra,Altea,Arona,Arosa,Ateca,Cordoba,Exeo,Ibiza,Leon,Mii,Tarraco,Toledo,Marbella,Ibiza ST,Leon ST',
    'Seres|3,5,SF5',
    'Skoda|Citigo,Elroq,Enyaq,Enyaq Coupé,Fabia,Kamiq,Karoq,Kodiaq,Octavia,Rapid,Roomster,Scala,Slavia,Superb,Yeti,Felicia,Favorit,Praktik,Epiq',
    'Smart|#1,#3,#5,EQ Forfour,EQ Fortwo,Forfour,Fortwo,Roadster,Crossblade',
    'SsangYong|Actyon,Actyon Sports,Korando,Kyron,Musso,Rexton,Rodius,Tivoli,Tivoli Grand,XLV,Torres',
    'Subaru|BRZ,Crosstrek,Forester,Impreza,Justy,Legacy,Levorg,Outback,Solterra,Tribeca,WRX,WRX STI,XV,Trezia,Vivio',
    'Suzuki|Alto,Baleno,Celerio,Grand Vitara,Ignis,Jimny,Kizashi,Liana,S-Cross,Splash,Swift,Swift Sport,SX4,SX4 S-Cross,Vitara,Wagon R,XL7,Across,Swace,e Vitara,Carry,Samurai,Cappuccino',
    'SWM|G01,G05,G01 F',
    'Tata|Indica,Indigo,Safari,Xenon,Nano,Aria',
    'Tesla|Cybertruck,Model 3,Model S,Model X,Model Y,Roadster',
    'Toyota|4Runner,Auris,Auris Touring Sports,Avensis,Aygo,Aygo X,bZ4X,C-HR,Camry,Corolla,Corolla Cross,Corolla Touring Sports,Corolla Verso,Crown,FJ Cruiser,GR Supra,GR Yaris,GR86,Hiace,Highlander,Hilux,iQ,Land Cruiser,Land Cruiser 70,Mirai,MR2,Paseo,Picnic,Previa,Prius,Prius+,Proace,Proace City,Proace Max,Proace Verso,RAV4,Starlet,Supra,Urban Cruiser,Verso,Verso-S,Yaris,Yaris Cross,Celica,Carina,Tercel,Lite-Ace,Dyna,Proace Electric',
    'VinFast|VF 3,VF 5,VF 6,VF 7,VF 8,VF 9',
    'Volkswagen|Amarok,Arteon,Beetle,Bora,Caddy,Caddy Maxi,California,Caravelle,Crafter,CC,e-Golf,e-Up,Fox,Golf,Golf Plus,Golf Sportsvan,Golf Variant,Golf GTI,Golf R,ID.3,ID.4,ID.5,ID.7,ID.7 Tourer,ID. Buzz,ID. Buzz Cargo,Jetta,Lupo,Multivan,Passat,Passat Variant,Phaeton,Polo,Polo GTI,Scirocco,Sharan,T-Cross,T-Roc,T-Roc Cabrio,Taigo,Taro,Tiguan,Tiguan Allspace,Touareg,Touran,Transporter,Transporter Kombi,Up!,Vento,XL1,Corrado,Derby,Santana,Eos,LT,Atlas,Tayron,Tayron',
    'Volvo|240,340,440,460,480,850,940,960,C30,C40,C70,EX30,EX40,EX90,FH,FL,FM,S40,S60,S70,S80,S90,V40,V40 Cross Country,V50,V60,V60 Cross Country,V70,V90,V90 Cross Country,XC40,XC60,XC70,XC90,EM90,FE,FMX',
    'Voyah|Free,Dreamer,Passion',
    'Wey|Coffee 01,Coffee 02',
    'Xpeng|G6,G9,P7,P5,X9',
    'Zeekr|001,7X,X,009',
    'Autre marque|'
  ];

  var COUNTRIES = [
    // code, nom, indicatif
    'BE|Belgique|+32', 'FR|France|+33', 'LU|Luxembourg|+352', 'NL|Pays-Bas|+31', 'DE|Allemagne|+49',
    'AL|Albanie|+355', 'AD|Andorre|+376', 'AT|Autriche|+43', 'BY|Biélorussie|+375', 'BA|Bosnie-Herzégovine|+387',
    'BG|Bulgarie|+359', 'CY|Chypre|+357', 'HR|Croatie|+385', 'DK|Danemark|+45', 'ES|Espagne|+34',
    'EE|Estonie|+372', 'FI|Finlande|+358', 'GR|Grèce|+30', 'HU|Hongrie|+36', 'IE|Irlande|+353',
    'IS|Islande|+354', 'IT|Italie|+39', 'LV|Lettonie|+371', 'LI|Liechtenstein|+423', 'LT|Lituanie|+370',
    'MK|Macédoine du Nord|+389', 'MT|Malte|+356', 'MD|Moldavie|+373', 'MC|Monaco|+377', 'ME|Monténégro|+382',
    'NO|Norvège|+47', 'PL|Pologne|+48', 'PT|Portugal|+351', 'CZ|République tchèque|+420', 'RO|Roumanie|+40',
    'GB|Royaume-Uni|+44', 'SM|Saint-Marin|+378', 'RS|Serbie|+381', 'SK|Slovaquie|+421', 'SI|Slovénie|+386',
    'SE|Suède|+46', 'CH|Suisse|+41', 'TR|Turquie|+90', 'UA|Ukraine|+380'
  ];

  /* Drapeaux : bandes verticales (v) ou horizontales (h), ou formes simples. Dessinés en SVG (les émojis de drapeaux ne s'affichent pas sous Windows). */
  var STRIPES = {
    BE: ['v', '#000', '#fdda24', '#ef3340'], FR: ['v', '#0055a4', '#fff', '#ef4135'], LU: ['h', '#ed2939', '#fff', '#00a1de'],
    NL: ['h', '#ae1c28', '#fff', '#21468b'], DE: ['h', '#000', '#dd0000', '#ffce00'], IT: ['v', '#009246', '#fff', '#ce2b37'],
    IE: ['v', '#169b62', '#fff', '#ff883e'], AT: ['h', '#ed2939', '#fff', '#ed2939'], PL: ['h', '#fff', '#dc143c'],
    UA: ['h', '#0057b7', '#ffd700'], BG: ['h', '#fff', '#00966e', '#d62612'], HU: ['h', '#cd2a3e', '#fff', '#436f4d'],
    RO: ['v', '#002b7f', '#fcd116', '#ce1126'], LT: ['h', '#fdb913', '#006a44', '#c1272d'], LV: ['h', '#9e3039', '#fff', '#9e3039'],
    EE: ['h', '#0072ce', '#000', '#fff'], RS: ['h', '#c6363c', '#0c4076', '#fff'], HR: ['h', '#ff0000', '#fff', '#171796'],
    SI: ['h', '#fff', '#005da4', '#ed1c24'], SK: ['h', '#fff', '#0b4ea2', '#ee1c25'], CZ: ['h', '#fff', '#d7141a'],
    ES: ['h', '#aa151b', '#f1bf00', '#f1bf00', '#aa151b'], MC: ['h', '#ce1126', '#fff'], MT: ['v', '#fff', '#cf142b'],
    AD: ['v', '#10069f', '#fedf00', '#d50032'], LI: ['h', '#002b7f', '#ce1126'], SM: ['h', '#fff', '#5eb6e4'],
    MD: ['v', '#0046ae', '#ffd200', '#cc092f'], BY: ['h', '#c8313e', '#c8313e', '#4aa657'], AL: ['h', '#e41e20'],
    MK: ['h', '#d20000'], ME: ['h', '#c40308'], BA: ['h', '#002395'], TR: ['h', '#e30a17'], PT: ['v', '#006600', '#006600', '#ff0000', '#ff0000', '#ff0000'],
    GR: ['h', '#0d5eaf', '#fff', '#0d5eaf', '#fff', '#0d5eaf', '#fff', '#0d5eaf', '#fff', '#0d5eaf'], CY: ['h', '#fff']
  };
  var NORDIC = { // fond, croix, contour (facultatif)
    DK: ['#c8102e', '#fff'], SE: ['#006aa7', '#fecc02'], NO: ['#ba0c2f', '#fff', '#00205b'], FI: ['#fff', '#003580'], IS: ['#02529c', '#fff', '#dc1e35']
  };

  function flagSvg(code) {
    var w = 30, h = 20, s = '', st = STRIPES[code], nd = NORDIC[code], i, n, cut;
    if (code === 'GB') {
      s = '<rect width="30" height="20" fill="#012169"/><path d="M0 0l30 20M30 0L0 20" stroke="#fff" stroke-width="4"/><path d="M0 0l30 20M30 0L0 20" stroke="#c8102e" stroke-width="1.6"/><path d="M15 0v20M0 10h30" stroke="#fff" stroke-width="6"/><path d="M15 0v20M0 10h30" stroke="#c8102e" stroke-width="3.4"/>';
    } else if (code === 'CH') {
      s = '<rect width="30" height="20" fill="#d52b1e"/><path d="M15 5v10M10 10h10" stroke="#fff" stroke-width="4"/>';
    } else if (nd) {
      var x = 9;
      s = '<rect width="30" height="20" fill="' + nd[0] + '"/>';
      if (nd[2]) s += '<path d="M' + x + ' 0v20M0 10h30" stroke="' + nd[1] + '" stroke-width="5"/><path d="M' + x + ' 0v20M0 10h30" stroke="' + nd[2] + '" stroke-width="2.4"/>';
      else s += '<path d="M' + x + ' 0v20M0 10h30" stroke="' + nd[1] + '" stroke-width="3.6"/>';
    } else if (st) {
      n = st.length - 1;
      for (i = 0; i < n; i++) {
        s += st[0] === 'v'
          ? '<rect x="' + (w / n * i) + '" width="' + (w / n + 0.2) + '" height="20" fill="' + st[i + 1] + '"/>'
          : '<rect y="' + (h / n * i) + '" width="30" height="' + (h / n + 0.2) + '" fill="' + st[i + 1] + '"/>';
      }
      if (code === 'PT') s = s.replace(/<rect x="[\d.]+" width="[\d.]+" height="20" fill="#f00"\/>/g, '') + '<rect x="12" width="18" height="20" fill="#f00"/><circle cx="12" cy="10" r="3.2" fill="#fc0"/>';
      if (code === 'TR') s += '<circle cx="12" cy="10" r="5" fill="#fff"/><circle cx="13.4" cy="10" r="4" fill="#e30a17"/>';
      if (code === 'CY') s += '<ellipse cx="15" cy="9" rx="7" ry="3" fill="#d57800"/>';
      if (code === 'MK') s += '<circle cx="15" cy="10" r="4" fill="#ffe600"/>';
      if (code === 'AL') s += '<path d="M10 6l5 3 5-3-1.5 6 1.5 4H10l1.5-4z" fill="#000"/>';
      if (code === 'ME') s += '<rect x="1.5" y="1.5" width="27" height="17" fill="none" stroke="#d3ae3b" stroke-width="1.5"/>';
      if (code === 'BA') s += '<path d="M10 0h14L10 14z" fill="#fecb00"/>';
      if (code === 'AT' || code === 'DK') { /* déjà complets */ }
    } else {
      s = '<rect width="30" height="20" fill="#ccc"/>';
    }
    return '<svg class="flag" viewBox="0 0 30 20" width="24" height="16" aria-hidden="true" focusable="false"><g>' + s + '</g></svg>';
  }

  function slug(name) {
    return name.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  }

  var brands = BRANDS.map(function (line) {
    var p = line.split('|');
    var models = p[1] ? p[1].split(',').filter(function (v, i, a) { return v && a.indexOf(v) === i; }) : [];
    return { name: p[0], slug: slug(p[0]), models: models, popular: POPULAIRES.indexOf(p[0]) !== -1 };
  });
  var other = brands.pop();
  var popular = POPULAIRES.map(function (n) { return brands.filter(function (b) { return b.name === n; })[0]; }).filter(Boolean);
  var rest = brands.filter(function (b) { return !b.popular; }).sort(function (a, b) { return a.name.localeCompare(b.name, 'fr'); });

  window.AUTOSAN_DATA = {
    brands: { popular: popular, others: rest, other: other },
    countries: COUNTRIES.map(function (c) { var p = c.split('|'); return { code: p[0], name: p[1], dial: p[2] }; }),
    flag: flagSvg,
    slug: slug
  };
})();
