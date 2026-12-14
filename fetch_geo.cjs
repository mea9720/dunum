const https = require('https');
const fs = require('fs');

function download(url, callback) {
  https.get(url, res => {
    if (res.statusCode >= 300 && res.statusCode < 400 && res.headers.location) {
      download(res.headers.location, callback);
    } else {
      let data = [];
      res.on('data', chunk => data.push(chunk));
      res.on('end', () => callback(Buffer.concat(data).toString('utf8')));
    }
  });
}

download('https://github.com/wmgeolab/geoBoundaries/raw/main/releaseData/gbOpen/SYR/ADM1/geoBoundaries-SYR-ADM1.geojson', body => {
  const geojson = JSON.parse(body);
  
  const mapping = {
    'damascus': 'دمشق',
    'rif dimashq': 'ريف دمشق',
    'aleppo': 'حلب',
    'homs': 'حمص',
    'hama': 'حماة',
    'lattakia': 'اللاذقية',
    'tartous': 'طرطوس',
    'idleb': 'إدلب',
    'deir-ez-zor': 'دير الزور',
    'ar-raqqa': 'الرقة',
    'al-hasakeh': 'الحسكة',
    'dara': 'درعا',
    'as-sweida': 'السويداء',
    'quneitra': 'القنيطرة'
  };

  geojson.features.forEach(f => {
    let engName = f.properties.shapeName.toLowerCase().trim();
    if (engName.includes('hasak')) engName = 'al-hasakeh';
    if (engName.includes('latak')) engName = 'lattakia';
    if (engName.includes('idleb') || engName.includes('idlib')) engName = 'idleb';
    if (engName.includes('sweida') || engName.includes('suway')) engName = 'as-sweida';
    if (engName.includes('quneitra')) engName = 'quneitra';
    if (engName.includes('dara') || engName.includes('daraa')) engName = 'dara';
    if (engName.includes('raqa') || engName.includes('raqqa')) engName = 'ar-raqqa';
    if (engName.includes('deir')) engName = 'deir-ez-zor';
    if (engName.includes('tart')) engName = 'tartous';
    if (engName.includes('rural damascus') || engName.includes('rif')) engName = 'rif dimashq';
    if (engName === 'damascus') engName = 'damascus';
    if (engName.includes('aleppo') || engName.includes('halab')) engName = 'aleppo';
    if (engName.includes('homs')) engName = 'homs';
    if (engName.includes('hama')) engName = 'hama';

    f.properties.name = mapping[engName] || f.properties.shapeName;
  });
  
  fs.writeFileSync('C:\\Users\\bkm\\Desktop\\dunum\\public\\data\\syria_governorates.geojson', JSON.stringify(geojson));
  console.log('Saved realistic geojson!');
});
