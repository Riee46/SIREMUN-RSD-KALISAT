import React from 'react';
import Chart from 'react-apexcharts';
import type { ApexOptions } from 'apexcharts';

interface GrafikPelayananProps {
  bulan: string;
  total: number;
}

const GrafikPelayanan = ({ bulan, total }: GrafikPelayananProps) => {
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
        columnWidth: '30%',
        borderRadius: 4,
      },
    },
    colors: ['#0D5C4D'],
    dataLabels: {
      enabled: true,
      style: { fontSize: '12px', fontWeight: 'bold', colors: ['#fff'] },
    },
    xaxis: {
      categories: [bulan],
      labels: { style: { colors: '#000', fontSize: '12px' } },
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
    legend: { show: false },
    tooltip: { theme: 'light' },
  };

  const series = [{ name: 'Total Pelayanan', data: [total] }];

  return (
    <div className='w-full'>
      <Chart options={options} series={series} type='bar' width='100%' height={320} />
    </div>
  );
};

export default GrafikPelayanan;