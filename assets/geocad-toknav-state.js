/* Hook espliciti da collegare sulla copia ufficiale di index.php. Nessuna sostituzione automatica del core. */
(function (root) {
  'use strict';
  const clone = value => JSON.parse(JSON.stringify(value));
  root.GeoCADTokNavState = {
    project: null,
    clear() { this.project = null; },
    restoreProject(data) { this.project = data.toknavImport ? clone(data.toknavImport) : null; },
    projectFields() { return this.project ? { toknavImport: clone(this.project) } : {}; },
    pointFields(point) {
      if (!point?.toknav) return {};
      return { code: point.code ?? point.toknav.code ?? '', origine: 'TokNav',
        tipo: point.toknav.tipo, toknav: clone(point.toknav) };
    },
    geoJSONFields(point) {
      if (!point?.toknav) return {};
      const p = point.toknav;
      const lat = point.path?.[0]?.lat, lng = point.path?.[0]?.lng;
      return { origine: 'TokNav', tipo: p.tipo, code: p.code, toknav_source_id: p.source_id,
        source_e: p.e, source_n: p.n, source_h: p.h, source_epsg: null,
        source_height_reference: 'non_verificato', datetime_local: p.datetime_local,
        datetime_utc: p.datetime_utc, datetime_kind: p.datetime_kind,
        gnss_status: p.gnss_status, gnss: clone(p.gnss),
        source_coordinates_changed: Math.abs(Number(lat)-p.lat)>1e-10 || Math.abs(Number(lng)-p.lng)>1e-10,
        toknav: clone(p) };
    }
  };
})(globalThis);
