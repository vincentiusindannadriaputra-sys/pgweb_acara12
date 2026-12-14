L.Geoserver = L.TileLayer.WMS.extend({
  initialize: function (baseLayerUrl, options) {
    var defaultWMSParams = {
      service: "WMS",
      request: "GetMap",
      version: "1.1.1",
      layers: "",
      styles: "",
      format: "image/png",
      transparent: true,
    };

    var wmsParams = L.extend(defaultWMSParams, options);
    L.TileLayer.WMS.prototype.initialize.call(this, baseLayerUrl, wmsParams);
  },
});

L.Geoserver.wms = function (baseLayerUrl, options) {
  return new L.Geoserver(baseLayerUrl, options);
};

L.Geoserver.legend = function (baseLayerUrl, options) {
  var legend = L.control({ position: "bottomleft" });
  legend.onAdd = function (map) {
    var div = L.DomUtil.create("div", "info legend");
    div.style.backgroundColor = "white";
    div.style.padding = "8px";
    div.style.borderRadius = "4px";
    div.style.boxShadow = "0 0 15px rgba(0,0,0,0.2)";

    var url =
      baseLayerUrl +
      "?REQUEST=GetLegendGraphic&VERSION=1.0.0&FORMAT=image/png&LAYER=" +
      options.layers;
    if (options.style) {
      url += "&STYLE=" + options.style;
    }

    div.innerHTML = '<img src="' + url + '" alt="Legend">';
    return div;
  };
  return legend;
};
