import { useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import api from "../../lib/axios";
import toast from "react-hot-toast";


export default function EditKoordinator() {
  const navigate = useNavigate();
  const { id } = useParams();

  const [form, setForm] = useState({
    nama: "",
    nik: "",
    no_hp: "",
    tps: "",
    alamat: "",
    province_code: 31,
    city_code: "",
    district_code: "",
    village_code: "",
  });

  const [cities, setCities] = useState([]);
  const [districts, setDistricts] = useState([]);
  const [villages, setVillages] = useState([]);

  const [loading, setLoading] = useState(true);

  /* =============================
      LOAD DETAIL KOORDINATOR
  ============================= */
  useEffect(() => {
    api.get(`/koordinator/${id}`)
      .then((res) => {
        const d = res.data.data;

        setForm({
          nama: d.nama,
          nik: d.nik,
          no_hp: d.no_hp,
          tps: d.tps,
          alamat: d.alamat,
          province_code: d.province_code,
          city_code: d.city_code,
          district_code: d.district_code,
          village_code: d.village_code,
        });

        // load wilayah
        loadCities(d.province_code);
        loadDistricts(d.city_code);
        loadVillages(d.district_code);
      })
      .finally(() => setLoading(false));
  }, [id]);

  /* =============================
      LOAD WILAYAH
  ============================= */

  const loadCities = async (provinceCode) => {
    const res = await api.get(`/wilayah/cities/${provinceCode}`);
    setCities(res.data);
  };

  const loadDistricts = async (cityCode) => {
    if (!cityCode) return;
    const res = await api.get(`/wilayah/districts/${cityCode}`);
    setDistricts(res.data);
  };

  const loadVillages = async (districtCode) => {
    if (!districtCode) return;
    const res = await api.get(`/wilayah/villages/${districtCode}`);
    setVillages(res.data);
  };


  /* =============================
      HANDLE CHANGE (CASCADE)
  ============================= */

  const handleChange = (e) => {
    const { name, value } = e.target;

    setForm((prev) => ({
      ...prev,
      [name]: value,
      ...(name === "city_code" && { district_code: "", village_code: "" }),
      ...(name === "district_code" && { village_code: "" }),
    }));

    if (name === "city_code") loadDistricts(value);
    if (name === "district_code") loadVillages(value);
  };

  /* =============================
      SUBMIT UPDATE
  ============================= */

const handleSubmit = async (e) => {
  e.preventDefault();

  const toastId = toast.loading("Menyimpan perubahan...");

  try {
    await api.put(`/koordinator/${id}`, form);

    toast.success("Data koordinator berhasil diperbarui", {
      id: toastId,
    });

    navigate(`/koordinator/${id}`);
  } catch (err) {
    console.log(err.response?.data);

    const errors = err.response?.data?.errors;

    if (errors) {
      // tampilkan error pertama saja (UX lebih bersih)
      const firstError = Object.values(errors)[0][0];
      toast.error(firstError, { id: toastId });
      return;
    }

    toast.error("Gagal memperbarui data", {
      id: toastId,
    });
  }
};


  if (loading) return <p className="text-center py-10">Loading...</p>;

  return (
    <div className="bg-white rounded-2xl p-8 shadow max-w-3xl mx-auto">
      <h2 className="text-2xl font-semibold mb-6 text-center">
        Edit Koordinator
      </h2>

      <form onSubmit={handleSubmit} className="space-y-5">

        {/* Nama */}
        <div>
          <label className="block mb-1 font-medium">Nama</label>
          <input
            name="nama"
            value={form.nama}
            onChange={handleChange}
            className="w-full border rounded-lg px-4 py-2"
            required
          />
        </div>

        {/* NIK */}
        <div>
          <label className="block mb-1 font-medium">NIK</label>
          <input
            name="nik"
            value={form.nik}
            onChange={handleChange}
            className="w-full border rounded-lg px-4 py-2"
            required
          />
        </div>

        {/* No HP & TPS */}
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label className="block mb-1 font-medium">No HP</label>
            <input
              name="no_hp"
              value={form.no_hp}
              onChange={handleChange}
              className="w-full border rounded-lg px-4 py-2"
              required
            />
          </div>

          <div>
            <label className="block mb-1 font-medium">TPS</label>
            <input
              name="tps"
              value={form.tps}
              onChange={handleChange}
              className="w-full border rounded-lg px-4 py-2"
              required
            />
          </div>
        </div>

        {/* Alamat */}
        <div>
          <label className="block mb-1 font-medium">Alamat</label>
          <textarea
            name="alamat"
            value={form.alamat}
            onChange={handleChange}
            className="w-full border rounded-lg px-4 py-2"
            required
          />
        </div>

        {/* WILAYAH */}
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">

          {/* Provinsi */}
          <div>
            <div className="mb-1 font-medium">Provinsi</div>
            <select
              value={31}
              disabled
              className="w-full border rounded-lg px-4 py-2 bg-gray-100"
            >
              <option value={31}>DKI JAKARTA</option>
            </select>
          </div>

          {/* Kota */}
          <div>
            <div className="mb-1 font-medium">Kota / Kabupaten</div>
            <select
              name="city_code"
              value={form.city_code}
              onChange={handleChange}
              className="w-full border rounded-lg px-4 py-2"
              required
            >
              <option value="" disabled>Pilih Kota</option>

              {cities.map((c) => (
                <option key={c.city_code} value={c.city_code}>
                  {c.city}
                </option>
              ))}
            </select>
          </div>

          {/* Kecamatan */}
          <div>
            <div className="mb-1 font-medium">Kecamatan</div>
            <select
              name="district_code"
              value={form.district_code}
              onChange={handleChange}
              className="w-full border rounded-lg px-4 py-2"
              required
              disabled={!form.city_code}
            >
              <option value="" disabled>Pilih Kecamatan</option>

              {districts.map((d) => (
                <option key={d.district_code} value={d.district_code}>
                  {d.district}
                </option>
              ))}
            </select>
          </div>

          {/* Kelurahan */}
          <div>
            <div className="mb-1 font-medium">Kelurahan</div>
            <select
              name="village_code"
              value={form.village_code}
              onChange={handleChange}
              className="w-full border rounded-lg px-4 py-2"
              required
              disabled={!form.district_code}
            >
              <option value="" disabled>Pilih Kelurahan</option>

              {villages.map((v) => (
                <option key={v.village_code} value={v.village_code}>
                  {v.village}
                </option>
              ))}
            </select>
          </div>

        </div>

        {/* BUTTON */}
        <div className="flex gap-4 pt-4">
          <button
            type="submit"
            className="bg-blue-900 text-white px-6 py-2 rounded-lg"
          >
            Update
          </button>

          <button
            type="button"
            onClick={() => navigate(`/koordinator/${id}`)}
            className="text-gray-500"
          >
            Batal
          </button>
        </div>

      </form>
    </div>
  );
}
