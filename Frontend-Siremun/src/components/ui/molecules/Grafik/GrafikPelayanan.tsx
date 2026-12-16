import React from 'react';
import Chart from 'react-apexcharts';
import type { ApexOptions } from 'apexcharts';

interface PelayananChartItem {
  jenis_tindakan: string;
  total_pelayanan: string | number;
}

interface GrafikPelayananProps {
  data: PelayananChartItem[];
  periode?: string;
}

const GrafikPelayanan = ({ data }: GrafikPelayananProps) => {
  const categories = data.map((d) => d.jenis_tindakan);
  const seriesData = data.map((d) => Number(d.total_pelayanan));

  const options: ApexOptions = {
    chart: {
      type: 'line', // Menggunakan tipe line agar saling menyambung
      width: '100%',
      toolbar: { show: false },
      background: 'transparent',
      parentHeightOffset: 0,
    },
    stroke: {
      curve: 'straight', // Garis lurus menyambung (bisa diganti 'smooth' jika ingin melengkung)
      width: 3,          // Ketebalan garis
      colors: ['#16B5A8'] // Warna garis (tosca)
    },
    markers: {
      size: 5,           // Ukuran titik pada setiap data
      colors: ['#FFFFFF'], // Warna titik putih
      strokeColors: '#16B5A8', // Border titik tosca
      strokeWidth: 2,
      hover: { size: 7 }
    },
    colors: ['#16B5A8'],
    dataLabels: {
      enabled: true,
      offsetY: -10,
      style: {
        fontSize: '11px',
        fontWeight: 'bold',
        colors: ['#0D9488'], // Warna angka
      },
      formatter: (val: number) => val.toLocaleString('id-ID'),
      background: {
        enabled: true,
        foreColor: '#0F172A',
        borderRadius: 2,
        padding: 4,
        opacity: 0.9,
        borderWidth: 1,
        borderColor: '#E2E8F0'
      }
    },
    xaxis: {
      categories,
      labels: {
        style: { colors: '#0F172A', fontSize: '11px', fontWeight: 600 },
        trim: false,
        hideOverlappingLabels: false,
      },
      axisBorder: { show: true, color: '#E2E8F0' },
      axisTicks: { show: false },
    },
    yaxis: {
      labels: {
        style: { colors: '#94A3B8', fontSize: '11px' },
        formatter: (val: number) => val.toLocaleString('id-ID'),
      },
    },
    grid: {
      show: true,
      borderColor: '#E2E8F0',
      strokeDashArray: 4, // Garis horizontal putus-putus
      padding: {
        left: 28,
        right: 20,
      },
      xaxis: { lines: { show: false } },
      yaxis: { lines: { show: true } },
    },
    legend: { show: false },
    tooltip: { enabled: true }, 
  };

  const series = [{ name: 'Total Pelayanan', data: seriesData }];

  return (
    <div className='w-full mt-4 pl-3 sm:pl-4 pr-2'>
      <Chart options={options} series={series} type='line' width='100%' height={250} />
    </div>
  );
};

export default GrafikPelayanan;