const fs = require('fs');

// Ray-casting algorithm for point in polygon
function pointInPolygon(point, vs) {
    let x = point[0], y = point[1];
    let inside = false;
    for (let i = 0, j = vs.length - 1; i < vs.length; j = i++) {
        let xi = vs[i][0], yi = vs[i][1];
        let xj = vs[j][0], yj = vs[j][1];
        let intersect = ((yi > y) != (yj > y))
            && (x < (xj - xi) * (y - yi) / (yj - yi) + xi);
        if (intersect) inside = !inside;
    }
    return inside;
}

function getCenter(coordinates, type) {
    let pts = [];
    if (type === 'Polygon') {
        pts = coordinates[0];
    } else if (type === 'MultiPolygon') {
        pts = coordinates[0][0];
    }
    
    let sumX = 0, sumY = 0;
    pts.forEach(p => { sumX += p[0]; sumY += p[1]; });
    return [sumX / pts.length, sumY / pts.length];
}

const adm1 = JSON.parse(fs.readFileSync('public/data/syria_governorates.geojson'));
const adm2 = JSON.parse(fs.readFileSync('public/data/syria_regions.geojson'));

adm2.features.forEach(f2 => {
    let center = getCenter(f2.geometry.coordinates, f2.geometry.type);
    let matchedAdm1 = 'Unknown';
    
    for (let f1 of adm1.features) {
        let isInside = false;
        if (f1.geometry.type === 'Polygon') {
            isInside = pointInPolygon(center, f1.geometry.coordinates[0]);
        } else if (f1.geometry.type === 'MultiPolygon') {
            for (let poly of f1.geometry.coordinates) {
                if (pointInPolygon(center, poly[0])) isInside = true;
            }
        }
        
        if (isInside) {
            matchedAdm1 = f1.properties.name; // This is the Arabic name!
            break;
        }
    }
    f2.properties.gov_name = matchedAdm1;
    // Map english name to Arabic if possible, else keep English.
    // We'll leave it as English for now except if we want to add a mapping table
});

fs.writeFileSync('public/data/syria_regions_mapped.geojson', JSON.stringify(adm2));
console.log('Mapped ADM2 features to ADM1!');
