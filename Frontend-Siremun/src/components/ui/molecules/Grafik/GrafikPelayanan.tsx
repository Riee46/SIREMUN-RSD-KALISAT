import React from 'react';
import Chart from 'react-apexcharts';
import type { ApexOptions } from 'apexcharts';

interface PelayananChartItem {
  jenis_pelayanan: string;
  total_pelayanan: string | number;
}

interface GrafikPelayananProps {
  data: PelayananChartItem[];
  periode?: string;
}

const GrafikPelayanan = ({ data, periode }: GrafikPelayananProps) => {
  const categories = data.map((d) => d.jenis_pelayanan);
  const seriesData = data.map((d) => Number(d.total_pelayanan));

  const options: ApexOptions = {
    chart: {
      type: 'bar',
      width: '100%',
      toolbar: { show: false },
      background: 'transparent',
      parentHeightOffset: 0,
    },
    plotOptions: {
      bar: {
        horizontal: false,
        columnWidth: '40%',
        borderRadius: 0,
        distributed: true,       
      },
    },
    colors: ['#0D5C4D'],
    dataLabels: {
      enabled: true,
      style: { fontSize: '12px', fontWeight: 'bold', colors: ['#fff'] },
      formatter: (val: number) => `${val}`,
    },
    xaxis: {
      categories,
      labels: {
        style: { colors: '#000', fontSize: '11px' },
        rotate: -15,
        trim: false,
      },
      axisBorder: { show: false },
      axisTicks: { show: false },
    },
    yaxis: {
      labels: { style: { colors: '#000', fontSize: '12px' } },
    },
    grid: {
      show: true,
      borderColor: '#ffffff80',
      strokeDashArray: 0,
      xaxis: { lines: { show: false } },
    },
    legend: { show: false },          // matikan legend karena distributed
    tooltip: {
      theme: 'light',
      y: { formatter: (val: number) => `${val} pelayanan` },
    },
  };

  const series = [{ name: 'Total Pelayanan', data: seriesData }];

  return (
    <div className='w-full'>
      {periode && (
        <p className='text-[12px] text-gray-600 mb-2'>
          Periode: <strong>{periode}</strong>
        </p>
      )}
      <Chart options={options} series={series} type='bar' width='100%' height={320} />
    </div>
  );
};

export default GrafikPelayanan;