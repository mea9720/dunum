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

download('https://github.com/wmgeolab/geoBoundaries/raw/main/releaseData/gbOpen/SYR/ADM2/geoBoundaries-SYR-ADM2.geojson', body => {
  const geojson = JSON.parse(body);
  
  // Just log a few features to see what the properties contain
  console.log("Total ADM2 features:", geojson.features.length);
  for(let i=0; i<3; i++) {
    console.log("Feature", i, geojson.features[i].properties);
  }
  
  fs.writeFileSync('C:\\Users\\bkm\\Desktop\\dunum\\public\\data\\syria_regions.geojson', JSON.stringify(geojson));
  console.log('Saved raw ADM2 geojson to syria_regions.geojson');
});
