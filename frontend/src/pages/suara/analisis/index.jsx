import { useEffect, useMemo, useState } from "react";
import api from "../../../lib/axios";
import MapAnalisis from "./mapAnalisis";

// Mapping kategori dari backend ke key internal
const CATEGORY_MAP = {
  "Straight Ticket": "straight",
  "Split Ticket": "split",
  "Non-Partisan": "nonpartisan",
};

// Mapping party code ke nama partai
const PARTY_NAMES = {
  100001: "PKB",
  100002: "Gerindra",
  100003: "PDIP",
  100004: "Golkar",
  100005: "NasDem",
  100006: "Demokrat",
  100007: "PAN",
  100008: "PKS",
  100009: "PPP",
  100010: "Perindo",
  100011: "PSI",
  100012: "Hanura",
};

// Mapping paslon ke nama
const PASLON_NAMES = {
  "01": "Paslon 01",
  "02": "Paslon 02",
  "03": "Paslon 03",
};

export default function AnalisisPaslonIndex() {
  const [data, setData] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [selectedDistrict, setSelectedDistrict] = useState(null);

  useEffect(() => {
    api
      .get("/analisis/straight-ticket/district")
      .then((res) => {
        // Normalize data dari backend
        const normalized = (res.data || []).map((item) => ({
          district: item.district,
          district_code: item.district_code,
          winner_paslon: item.winner_paslon,
          winner_paslon_label: PASLON_NAMES[item.winner_paslon] || `Paslon ${item.winner_paslon}`,
          party_winner: item.party_winner,
          party_winner_label: PARTY_NAMES[item.party_winner] || item.party_winner,
          category: item.category,
          category_key: CATEGORY_MAP[item.category] || "unknown",
        }));
        setData(normalized);
        setLoading(false);
      })
      .catch((err) => {
        console.error("API ERROR:", err.response?.data || err);
        setError(err.response?.data?.message || "Gagal memuat data analisis");
        setLoading(false);
      });
  }, []);

  /* =========================
     SUMMARY - Hitung persentase tiap kategori
  ========================= */
  const summary = useMemo(() => {
    const total = data.length || 1;
    const count = { straight: 0, split: 0, nonpartisan: 0 };

    data.forEach((d) => {
      const key = d.category_key;
      if (count[key] !== undefined) {
        count[key]++;
      }
    });

    return {
      straight: Math.round((count.straight / total) * 100),
      split: Math.round((count.split / total) * 100),
      nonpartisan: Math.round((count.nonpartisan / total) * 100),
      count: count,
      total: data.length,
    };
  }, [data]);

  /* =========================
     GROUP DATA BY CATEGORY
  ========================= */
  const groupedData = useMemo(() => {
    const groups = {
      straight: [],
      split: [],
      nonpartisan: [],
    };

    data.forEach((d) => {
      if (groups[d.category_key]) {
        groups[d.category_key].push(d);
      }
    });

    return groups;
  }, [data]);

  if (loading) {
    return (
      <div className="p-4 flex items-center justify-center">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
        <span className="ml-2">Loading...</span>
      </div>
    );
  }

  if (error) {
    return (
      <div className="p-4 text-red-600">
        <p>Error: {error}</p>
      </div>
    );
  }

  return (
    <div className="p-4 space-y-4">
      <h1 className="text-lg font-semibold">
        Analisis Pola Straight Ticket vs Split Ticket per Kecamatan
      </h1>
      <p className="text-sm text-gray-600">
        Membandingkan konsistensi antara paslon pemenang dan partai dominan di setiap kecamatan
      </p>

      {/* Summary Cards */}
      <div className="grid grid-cols-3 gap-4">
        <SummaryCard 
          title="Straight Ticket" 
          value={summary.straight} 
          count={summary.count.straight}
          color="bg-green-100 border-green-500"
          description="Partai dominan = koalisi paslon pemenang"
        />
        <SummaryCard 
          title="Split Ticket" 
          value={summary.split} 
          count={summary.count.split}
          color="bg-red-100 border-red-500"
          description="Partai dominan ≠ koalisi paslon pemenang"
        />
        <SummaryCard 
          title="Non-Partisan" 
          value={summary.nonpartisan} 
          count={summary.count.nonpartisan}
          color="bg-yellow-100 border-yellow-500"
          description="Data partai tidak tersedia"
        />
      </div>

      {/* Map and Category Cards */}
      <div className="grid grid-cols-12 gap-4">
        <div className="col-span-7 border rounded bg-white">
          <MapAnalisis data={data} />
        </div>

        <div className="col-span-5 space-y-4">
          {/* Straight Ticket Card */}
          <CategoryCard
            title="Straight Ticket"
            description="Kecamatan dengan partai dominan sesuai koalisi paslon pemenang"
            color="green"
            icon="✓"
            districts={groupedData.straight}
            onDistrictClick={setSelectedDistrict}
          />

          {/* Split Ticket Card */}
          <CategoryCard
            title="Split Ticket"
            description="Kecamatan dengan partai dominan berbeda dari koalisi paslon pemenang"
            color="red"
            icon="✗"
            districts={groupedData.split}
            onDistrictClick={setSelectedDistrict}
          />

          {/* Non-Partisan Card */}
          <CategoryCard
            title="Non-Partisan"
            description="Kecamatan tanpa data partai dominan"
            color="yellow"
            icon="?"
            districts={groupedData.nonpartisan}
            onDistrictClick={setSelectedDistrict}
          />
        </div>
      </div>

      {/* Modal Detail */}
      {selectedDistrict && (
        <DetailModal
          district={selectedDistrict}
          onClose={() => setSelectedDistrict(null)}
        />
      )}
    </div>
  );
}

/* =========================
   SUMMARY CARD COMPONENT
========================= */
function SummaryCard({ title, value, count, color, description }) {
  return (
    <div className={`border-l-4 rounded p-3 bg-white ${color}`}>
      <div className="text-sm text-gray-500">{title}</div>
      <div className="text-2xl font-semibold">{value}%</div>
      <div className="text-xs text-gray-400">{count} kecamatan</div>
      <div className="text-xs text-gray-500 mt-1">{description}</div>
    </div>
  );
}

/* =========================
   CATEGORY CARD COMPONENT
========================= */
function CategoryCard({ title, description, color, icon, districts, onDistrictClick }) {
  const colorStyles = {
    green: {
      bg: "bg-green-50",
      border: "border-green-200",
      header: "bg-green-100",
      text: "text-green-800",
      badge: "bg-green-500",
      hover: "hover:bg-green-100",
    },
    red: {
      bg: "bg-red-50",
      border: "border-red-200",
      header: "bg-red-100",
      text: "text-red-800",
      badge: "bg-red-500",
      hover: "hover:bg-red-100",
    },
    yellow: {
      bg: "bg-yellow-50",
      border: "border-yellow-200",
      header: "bg-yellow-100",
      text: "text-yellow-800",
      badge: "bg-yellow-500",
      hover: "hover:bg-yellow-100",
    },
  };

  const styles = colorStyles[color] || colorStyles.green;

  return (
    <div className={`border rounded-lg overflow-hidden ${styles.border} ${styles.bg}`}>
      {/* Header */}
      <div className={`px-4 py-3 ${styles.header} flex items-center justify-between`}>
        <div className="flex items-center gap-2">
          <span className={`w-6 h-6 rounded-full ${styles.badge} text-white flex items-center justify-center text-sm font-bold`}>
            {icon}
          </span>
          <div>
            <h3 className={`font-semibold ${styles.text}`}>{title}</h3>
            <p className="text-xs text-gray-600">{description}</p>
          </div>
        </div>
        <span className={`px-2 py-1 rounded-full text-xs font-semibold ${styles.badge} text-white`}>
          {districts.length}
        </span>
      </div>

      {/* District List */}
      <div className="max-h-40 overflow-y-auto">
        {districts.length === 0 ? (
          <div className="px-4 py-3 text-sm text-gray-500 italic">
            Tidak ada data
          </div>
        ) : (
          <ul className="divide-y divide-gray-200">
            {districts.map((district, idx) => (
              <li
                key={idx}
                onClick={() => onDistrictClick(district)}
                className={`px-4 py-2 cursor-pointer transition-colors ${styles.hover} flex items-center justify-between`}
              >
                <span className="text-sm font-medium text-gray-800">
                  {district.district}
                </span>
                <span className="text-xs text-gray-500">
                  {district.winner_paslon_label}
                </span>
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  );
}

/* =========================
   DETAIL MODAL COMPONENT
========================= */
function DetailModal({ district, onClose }) {
  const categoryColors = {
    "Straight Ticket": "bg-green-500",
    "Split Ticket": "bg-red-500",
    "Non-Partisan": "bg-yellow-500",
  };

  return (
    <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[9999]">
      <div className="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 overflow-hidden">
        {/* Modal Header */}
        <div className={`px-6 py-4 ${categoryColors[district.category] || 'bg-gray-500'} text-white`}>
          <div className="flex items-center justify-between">
            <h2 className="text-xl font-bold">{district.district}</h2>
            <button
              onClick={onClose}
              className="text-white hover:text-gray-200 text-2xl font-bold"
            >
              ×
            </button>
          </div>
          <div className="mt-1">
            <span className="inline-block px-2 py-1 bg-white bg-opacity-20 rounded text-sm">
              {district.category}
            </span>
          </div>
        </div>

        {/* Modal Body */}
        <div className="px-6 py-4 space-y-4">
          {/* Paslon Pemenang */}
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold">
              {district.winner_paslon}
            </div>
            <div>
              <div className="text-xs text-gray-500">Paslon Pemenang</div>
              <div className="font-semibold text-gray-800">
                {district.winner_paslon_label}
              </div>
            </div>
          </div>

          {/* Partai Dominan */}
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center text-purple-600">
              🏛️
            </div>
            <div>
              <div className="text-xs text-gray-500">Partai Dominan</div>
              <div className="font-semibold text-gray-800">
                {district.party_winner_label || "Tidak ada data"}
              </div>
              {district.party_winner && (
                <div className="text-xs text-gray-400">
                  Kode: {district.party_winner}
                </div>
              )}
            </div>
          </div>

          {/* Penjelasan Kategori */}
          <div className="bg-gray-50 rounded-lg p-3 mt-4">
            <div className="text-xs text-gray-500 mb-1">Analisis</div>
            <p className="text-sm text-gray-700">
              {district.category === "Straight Ticket" && (
                <>Partai dominan <strong>{district.party_winner_label}</strong> merupakan bagian dari koalisi pendukung <strong>{district.winner_paslon_label}</strong>. Ini menunjukkan konsistensi pemilih dalam memilih paslon dan partai.</>
              )}
              {district.category === "Split Ticket" && (
                <>Partai dominan <strong>{district.party_winner_label}</strong> bukan bagian dari koalisi pendukung <strong>{district.winner_paslon_label}</strong>. Ini menunjukkan pemilih memisahkan pilihan antara paslon dan partai.</>
              )}
              {district.category === "Non-Partisan" && (
                <>Data partai tidak tersedia untuk kecamatan ini, sehingga tidak dapat ditentukan apakah pemilih konsisten atau tidak.</>
              )}
            </p>
          </div>
        </div>

        {/* Modal Footer */}
        <div className="px-6 py-3 bg-gray-50 flex justify-end">
          <button
            onClick={onClose}
            className="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded-lg text-sm font-medium transition-colors"
          >
            Tutup
          </button>
        </div>
      </div>
    </div>
  );
}
