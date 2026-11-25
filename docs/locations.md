# Region II locations

Poffy supports Tuguegarao City and the 28 municipalities of Cagayan province in Region II. The app keeps the nine-digit codes used by its original quizzes and PSGC endpoints.

The directory in `config/locations.php` provides the town names directly. Each entry also has a representative point for the Open-Meteo forecast. The original seven points use Open-Meteo geocoding and GeoNames. The remaining points are calculated inside the largest mapped polygon for each place.

When a player chooses **Use my location**, their browser checks the device position against `public/data/cagayan-boundaries.json`. That file uses simplified city and municipality polygons, including island groups and holes. A match is a suggestion that the player can change. A device position near a boundary can be imprecise, and manual search works without location permission. Only the selected town code is sent to Laravel.

The bundled boundaries are rounded and stripped of unused fields from the medium-resolution Philippines JSON Maps files. That project matches the public boundaries from NAMRIA and the Philippine Statistics Authority, via OCHA's Common Operational Dataset, to PSGC codes. The two sets of codes were matched on 24 November 2026.

- [PSGC Region II city and municipality directory](https://psgc.gitlab.io/api/regions/020000000/cities-municipalities/)
- [Philippine Statistics Authority region directory](https://psa.gov.ph/classification/psgc/regions)
- [Philippines JSON Maps sources and license](https://github.com/faeldon/philippines-json-maps#sources-and-license)
- [OCHA Philippines administrative boundaries, CC BY-IGO](https://data.humdata.org/dataset/cod-ab-phl)
- [Open-Meteo geocoding and GeoNames attribution](https://open-meteo.com/en/docs/geocoding-api)
