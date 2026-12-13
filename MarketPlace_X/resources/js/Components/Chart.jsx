import React from "react";
import { Line } from "react-chartjs-2";
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
} from "chart.js";

ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend
);

const Chart = ({ data, label, isOrderChart }) => {
    const fillMissingDays = (data) => {
        const today = new Date();
        const startDate = new Date(today);
        startDate.setDate(today.getDate() - 6);

        const result = [];
        for (
            let date = startDate;
            date <= today;
            date.setDate(date.getDate() + 1)
        ) {
            const formattedDate = date.toISOString().split("T")[0];
            const existingData = data.find(
                (item) => item.day === formattedDate
            );
            result.push(
                existingData || {
                    day: formattedDate,
                    daily_orders: 0,
                    daily_revenue: 0,
                }
            );
        }
        return result;
    };

    const processData = (data) => {
        return data.map((item) => {
            const value = isOrderChart
                ? parseInt(
                      item.daily_orders ||
                          item.weekly_orders ||
                          item.monthly_orders ||
                          item.yearly_orders ||
                          0
                  )
                : parseFloat(
                      item.daily_revenue ||
                          item.weekly_revenue ||
                          item.monthly_revenue ||
                          item.yearly_revenue ||
                          0
                  );

            const label = item.day || item.week || item.month || item.year;

            return { label, value };
        });
    };

    const filledData =
        data.length && data[0].day
            ? fillMissingDays(data).map((item) => ({
                  label: item.day,
                  value: isOrderChart
                      ? parseInt(item.daily_orders) || 0
                      : parseFloat(item.daily_revenue) || 0,
              }))
            : processData(data);

    const chartData = {
        labels: filledData.map((item) => item.label),
        datasets: [
            {
                label: label,
                data: filledData.map((item) => item.value),
                backgroundColor: "rgba(75, 192, 192, 0.2)",
                borderColor: "rgba(255, 179, 0, 0.529)",
                pointBackgroundColor: "#eeeeee",
                pointBorderColor: "#eeeeee",
                fill: false,
            },
        ],
    };

    const chartOptions = {
        responsive: true,
        scales: {
            x: {
                ticks: {
                    color: "#eeeeee",
                },
                grid: {
                    color: "rgba(255, 255, 255, 0.2)",
                },
            },
            y: {
                ticks: {
                    color: "#eeeeee",
                    callback: function (value) {
                        return isOrderChart
                            ? Math.floor(value).toLocaleString("pl-PL")
                            : value.toLocaleString("pl-PL", {
                                  minimumFractionDigits: 2,
                                  maximumFractionDigits: 2,
                              });
                    },
                    stepSize: 1,
                },
            },
        },
        plugins: {
            legend: {
                labels: {
                    color: "#eeeeee",
                    font: {
                        size: 16,
                    },
                },
            },
        },
    };

    return (
        <div className="chart-container">
            <Line data={chartData} options={chartOptions} />
        </div>
    );
};

export default Chart;
