<?php
// Konfigurasi Database
$servername = "localhost";
$username   = "root";
$password   = ""; 
$dbname     = "gereja";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Mengambil data dari tabel data_gereja
$sql = "SELECT * FROM data_gereja";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WebGIS DIY - GeoServer + LeafletJS</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body { 
            margin: 0; 
            padding: 0; 
            font-family: sans-serif; 
        }
        /* Ukuran peta default (60% layar) */
        #map { 
            height: 60vh; 
            width: 100%; 
            transition: height 0.3s ease;
        }
        /* Class tambahan saat mode full layar aktif */
        #map.fullscreen-map {
            height: 100vh;
        }
        .legend-box { 
            background: white; 
            padding: 8px; 
            border-radius: 4px; 
            box-shadow: 0 0 15px rgba(0,0,0,0.2); 
            font-size: 12px; 
        }
        /* Styling tombol toggle di dalam peta */
        .toggle-btn {
            background: white;
            border: 2px solid rgba(0,0,0,0.2);
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 1px 5px rgba(0,0,0,0.4);
        }
        .toggle-btn:hover {
            background: #f4f4f4;
        }
        .table-container {
            padding: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px;
        }
        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>

    <!-- Bagian Peta -->
    <div id="map"></div>

    <!-- Bagian Tabel Data -->
    <div class="table-container" id="table-section">
        <h3>Data Persebaran Gereja</h3>
        <p><a href='input/index.html' style='color: green; text-decoration: underline; font-weight: bold;'>+ Input data</a></p>

        <?php
        if ($result && $result->num_rows > 0) {
            echo "<table>";
            echo "<tr>
                    <th>Nomor</th>
                    <th>Gereja</th>
                    <th>Kalurahan</th>
                    <th>Kapanewon</th>
                    <th>Latitude</th>
                    <th>Longitude</th>
                    <th>Aksi</th>
                  </tr>";

            $no = 1;
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td align='center'>" . $no++ . "</td>";
                echo "<td>" . htmlspecialchars($row["gereja"]) . "</td>";
                echo "<td>" . htmlspecialchars($row["kalurahan"]) . "</td>";
                echo "<td>" . htmlspecialchars($row["kapanewon"]) . "</td>";
                echo "<td>" . $row["latitude"] . "</td>";
                echo "<td>" . $row["longitude"] . "</td>";
                echo "<td align='center'>
                        <a href='edit/index.php?id=" . $row["id"] . "' style='color: blue;'>edit</a> | 
                        <a href='delete.php?id=" . $row["id"] . "' style='color: red;' onclick='return confirm(\"Yakin ingin menghapus data " . htmlspecialchars($row["gereja"], ENT_QUOTES) . "?\")'>hapus</a>
                      </td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>Tidak ada data.</p>";
        }

        $conn->close();
        ?>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        var map = L.map("map").setView([-7.7956, 110.3695], 10);

        var osm = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        // Layer 1: Batas Kecamatan Jogja
        var wmsLayer1 = L.tileLayer.wms("http://localhost:8080/geoserver/pgweb_10/wms", {
            layers: "pgweb_10:Batas_Kecamatan_Jogja",
            format: "image/png",
            transparent: true
        }).addTo(map);

        // Layer 2: Jalan DIY
        var wmsLayer2 = L.tileLayer.wms("http://localhost:8080/geoserver/pgweb_10/wms", {
            layers: "pgweb_10:Jalan_DIY",
            format: "image/png",
            transparent: true
        }).addTo(map);

        // Layer 3: Persebaran Gereja dari Database MySQL
        var wmsLayer3 = L.tileLayer.wms("http://localhost:8080/geoserver/pgweb_10/wms", {
            layers: "pgweb_10:data_gereja",
            format: "image/png",
            transparent: true
        }).addTo(map);

        // Legenda Gabungan
        var legend = L.control({ position: "bottomleft" });
        legend.onAdd = function() {
            var div = L.DomUtil.create("div", "legend-box");
            div.innerHTML = 
                '<strong>Batas Kecamatan</strong><br>' +
                '<img src="http://localhost:8080/geoserver/pgweb_10/wms?REQUEST=GetLegendGraphic&VERSION=1.0.0&FORMAT=image/png&LAYER=pgweb_10:Batas_Kecamatan_Jogja"><br><br>' +
                '<strong>Persebaran Gereja</strong><br>' +
                '<img src="http://localhost:8080/geoserver/pgweb_10/wms?REQUEST=GetLegendGraphic&VERSION=1.0.0&FORMAT=image/png&LAYER=pgweb_10:data_gereja">';
            return div;
        };
        legend.addTo(map);

        // Kontrol Layer
        L.control.layers(
            { "OpenStreetMap": osm },
            { 
                "Batas Kecamatan Jogja": wmsLayer1, 
                "Jalan DIY": wmsLayer2,
                "Persebaran Gereja": wmsLayer3
            }
        ).addTo(map);

        // Kontrol Tombol Full Layar / Tampilkan Tabel
        var toggleControl = L.control({ position: "bottomright" });
        toggleControl.onAdd = function() {
            var btn = L.DomUtil.create("button", "toggle-btn");
            btn.innerHTML = "⛶ Peta Full Layar";
            btn.type = "button";
            
            // Mencegah klik tombol ikut menggeser peta
            L.DomEvent.disableClickPropagation(btn);

            btn.onclick = function() {
                var mapDiv = document.getElementById("map");
                var tableSection = document.getElementById("table-section");

                mapDiv.classList.toggle("fullscreen-map");

                if (mapDiv.classList.contains("fullscreen-map")) {
                    tableSection.style.display = "none";
                    btn.innerHTML = "◱ Tampilkan Tabel";
                } else {
                    tableSection.style.display = "block";
                    btn.innerHTML = "⛶ Peta Full Layar";
                }

                // Merender ulang ukuran peta setelah transisi selesai agar tidak abu-abu
                setTimeout(function() {
                    map.invalidateSize();
                }, 310);
            };
            return btn;
        };
        toggleControl.addTo(map);
    </script>
</body>
</html>