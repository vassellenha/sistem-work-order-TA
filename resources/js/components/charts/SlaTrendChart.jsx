import TrendLineChart from './TrendLineChart';
import { priorityList } from '../../lib/priority';

/**
 * Seri grafik mengikuti prioritas yang benar-benar ada, bukan empat nama tetap.
 *
 * Dengan nama tetap, prioritas buatan Admin tidak pernah punya garis di grafik
 * sekalipun datanya dikirim server — dan prioritas yang diganti namanya
 * meninggalkan garis kosong yang tidak pernah bergerak.
 */
function series() {
    return priorityList().map((p) => ({ key: p.name, color: p.color }));
}

export default function SlaTrendChart({ data = [] }) {
    return <TrendLineChart data={data} series={series()} />;
}
