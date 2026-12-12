import TrendLineChart from './TrendLineChart';

const SERIES = [
    { key: 'Incident', color: '#f26b21' },
    { key: 'Service Request', color: '#5b7c99' },
    { key: 'Access Request', color: '#e0c7a8' },
];

export default function TicketTrendChart({ data = [] }) {
    return <TrendLineChart data={data} series={SERIES} />;
}
