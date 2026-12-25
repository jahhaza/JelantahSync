import './motion';
import './menu';
import './panel';
import './konfirmasi';

// Leaflet hanya diunduh di halaman berpeta, dari server sendiri.
window.muatPeta = async () => {
    const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
    window.L = L;
};
