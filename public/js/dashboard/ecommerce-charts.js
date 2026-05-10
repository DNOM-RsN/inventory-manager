document.addEventListener('DOMContentLoaded', function() {
    if (!window.dashConfig) return;

    // Colors from Controller or Defaults
    const gpsColors = window.dashConfig.gpsChartData.colors || ['#10B981', '#3B82F6', '#6B7280'];
    const gpsLabels = window.dashConfig.gpsChartData.labels || [];
    const gpsData = window.dashConfig.gpsChartData.data || [];

    const distDates = window.dashConfig.distributionChartData.categories || [];
    const distCounts = window.dashConfig.distributionChartData.data || [];

    const getChartColors = (isDark) => {
        return {
            text: isDark ? '#94a3b8' : '#64748B',
            grid: isDark ? '#334155' : '#e2e8f0',
            donutTotal: isDark ? '#F8FAFC' : '#1E293B',
            tooltipBg: isDark ? '#1e293b' : '#ffffff',
            tooltipBorder: isDark ? '#334155' : '#e2e8f0',
        };
    };

    let isDark = document.documentElement.classList.contains('dark');
    let themeColors = getChartColors(isDark);

    // --- GPS Chart ---
    const gpsOptions = {
        series: gpsData,
        labels: gpsLabels,
        chart: {
            type: 'donut',
            height: 350,
            fontFamily: 'Outfit, sans-serif',
            background: 'transparent',
            animations: {
                enabled: true,
                easing: 'easeinout',
                speed: 800,
            }
        },
        colors: gpsColors,
        plotOptions: {
            pie: {
                donut: {
                    size: '75%',
                    labels: {
                        show: true,
                        name: {
                            show: true,
                            fontSize: '14px',
                            fontWeight: 500,
                            color: themeColors.text,
                            offsetY: -10,
                        },
                        value: {
                            show: true,
                            fontSize: '30px',
                            fontWeight: 700,
                            color: themeColors.donutTotal,
                            offsetY: 10,
                            formatter: function(val) {
                                return val;
                            }
                        },
                        total: {
                            show: true,
                            label: 'Total',
                            fontWeight: 500,
                            fontSize: '14px',
                            color: themeColors.text,
                            formatter: function(w) {
                                return w.globals.seriesTotals.reduce((a, b) => {
                                    return a + b
                                }, 0)
                            }
                        }
                    }
                }
            }
        },
        dataLabels: {
            enabled: false
        },
        legend: {
            position: 'bottom',
            fontFamily: 'Outfit, sans-serif',
            markers: {
                radius: 12,
            },
            itemMargin: {
                horizontal: 10,
                vertical: 5
            }
        },
        stroke: {
            show: false
        },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            style: {
                fontSize: '12px',
                fontFamily: 'Outfit, sans-serif',
            },
            y: {
                formatter: function(val) {
                    return val + " unidades"
                }
            }
        },
        theme: {
            mode: isDark ? 'dark' : 'light',
        }
    };

    const gpsEl = document.querySelector("#gpsStatusChart");
    if (gpsEl) {
        const gpsChart = new ApexCharts(gpsEl, gpsOptions);
        gpsChart.render();
        window.gpsChart = gpsChart;
    }

    // --- Distributions Chart ---
    const distOptions = {
        series: [{
            name: 'Distribuciones',
            data: distCounts
        }],
        chart: {
            type: 'area',
            height: 320,
            fontFamily: 'Outfit, sans-serif',
            toolbar: {
                show: false
            },
            background: 'transparent',
            animations: {
                enabled: true,
                easing: 'easeinout',
                speed: 800,
            }
        },
        colors: ['#6366f1'], // Indigo 500
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.4,
                opacityTo: 0.05,
                stops: [0, 90, 100]
            }
        },
        dataLabels: {
            enabled: false
        },
        stroke: {
            curve: 'smooth',
            width: 3,
            lineCap: 'round'
        },
        xaxis: {
            categories: distDates,
            axisBorder: {
                show: false
            },
            axisTicks: {
                show: false
            },
            labels: {
                style: {
                    colors: themeColors.text,
                    fontSize: '12px',
                    fontFamily: 'Outfit, sans-serif',
                }
            },
            tooltip: {
                enabled: false,
            }
        },
        yaxis: {
            labels: {
                style: {
                    colors: themeColors.text,
                    fontSize: '12px',
                    fontFamily: 'Outfit, sans-serif',
                }
            }
        },
        grid: {
            borderColor: themeColors.grid,
            strokeDashArray: 4,
            yaxis: {
                lines: {
                    show: true
                }
            },
            xaxis: {
                lines: {
                    show: false
                }
            },
            padding: {
                top: 0,
                right: 0,
                bottom: 0,
                left: 10
            }
        },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            style: {
                fontSize: '12px',
                fontFamily: 'Outfit, sans-serif',
            },
            x: {
                show: true,
            },
            marker: {
                show: true,
            },
        },
        theme: {
            mode: isDark ? 'dark' : 'light',
        }
    };

    const distEl = document.querySelector("#distributionsChart");
    if (distEl) {
        const distChart = new ApexCharts(distEl, distOptions);
        distChart.render();
        window.distChart = distChart;
    }

    // --- Priority Chart ---
    const priorityColors = window.dashConfig.priorityChartData.colors || ['#10B981', '#F59E0B', '#EF4444'];
    const priorityLabels = window.dashConfig.priorityChartData.labels || [];
    const priorityData = window.dashConfig.priorityChartData.data || [];

    const priorityOptions = {
        series: priorityData,
        labels: priorityLabels,
        chart: {
            type: 'donut',
            height: 300,
            fontFamily: 'Outfit, sans-serif',
        },
        colors: priorityColors,
        plotOptions: {
            pie: {
                donut: {
                    size: '65%',
                    labels: {
                        show: true,
                        name: {
                            show: true
                        },
                        value: {
                            show: true,
                            color: themeColors.donutTotal,
                            fontSize: '24px',
                            fontWeight: 700
                        },
                        total: {
                            show: true,
                            label: 'Tickets',
                            color: themeColors.text
                        }
                    }
                }
            }
        },
        legend: {
            position: 'bottom'
        },
        theme: {
            mode: isDark ? 'dark' : 'light'
        }
    };

    const priorityEl = document.querySelector("#priorityChart");
    if (priorityEl) {
        const priorityChart = new ApexCharts(priorityEl, priorityOptions);
        priorityChart.render();
        window.priorityChart = priorityChart;
    }

    // --- Revision Type Chart (Donut) ---
    const revisionColors = window.dashConfig.ticketRevisionChartData.colors || ['#3B82F6', '#8B5CF6', '#EC4899'];
    const revisionLabels = window.dashConfig.ticketRevisionChartData.labels || [];
    const revisionData = window.dashConfig.ticketRevisionChartData.data || [];

    const revisionOptions = {
        series: revisionData,
        labels: revisionLabels,
        chart: {
            type: 'donut',
            height: 300,
            fontFamily: 'Outfit, sans-serif',
            background: 'transparent',
        },
        colors: revisionColors,
        plotOptions: {
            pie: {
                donut: {
                    size: '65%',
                    labels: {
                        show: true,
                        name: { show: true },
                        value: {
                            show: true,
                            color: themeColors.donutTotal,
                            fontSize: '24px',
                            fontWeight: 700
                        },
                        total: {
                            show: true,
                            label: 'Total',
                            color: themeColors.text
                        }
                    }
                }
            }
        },
        legend: { position: 'bottom' },
        theme: { mode: isDark ? 'dark' : 'light' }
    };

    const revisionEl = document.querySelector("#revisionTypeChart");
    if (revisionEl) {
        const revisionChart = new ApexCharts(revisionEl, revisionOptions);
        revisionChart.render();
        window.revisionChart = revisionChart;
    }

    // --- Problem Type Chart (Horizontal Bar) ---
    const problemColors = window.dashConfig.ticketProblemChartData.colors || ['#F43F5E', '#FB923C', '#FACC15', '#4ADE80', '#2DD4BF'];
    const problemLabels = window.dashConfig.ticketProblemChartData.labels || [];
    const problemData = window.dashConfig.ticketProblemChartData.data || [];

    const problemOptions = {
        series: [{
            name: 'Casos',
            data: problemData
        }],
        chart: {
            type: 'bar',
            height: 300,
            fontFamily: 'Outfit, sans-serif',
            toolbar: { show: false },
            background: 'transparent',
        },
        colors: [problemColors[0]],
        plotOptions: {
            bar: {
                horizontal: true,
                distributed: true,
                borderRadius: 4,
                barHeight: '60%',
            }
        },
        dataLabels: { enabled: true },
        xaxis: {
            categories: problemLabels,
            labels: {
                style: {
                    colors: themeColors.text,
                    fontSize: '11px'
                }
            }
        },
        yaxis: {
            labels: {
                style: {
                    colors: themeColors.text,
                    fontSize: '11px'
                }
            }
        },
        grid: {
            borderColor: themeColors.grid,
            xaxis: { lines: { show: true } }
        },
        legend: { show: false },
        theme: { mode: isDark ? 'dark' : 'light' }
    };

    const problemEl = document.querySelector("#problemTypeChart");
    if (problemEl) {
        const problemChart = new ApexCharts(problemEl, problemOptions);
        problemChart.render();
        window.problemChart = problemChart;
    }

    // --- Dynamic Dark Mode Handler ---
    const updateCharts = () => {
        isDark = document.documentElement.classList.contains('dark');
        themeColors = getChartColors(isDark);

        // Update GPS Chart
        if (window.gpsChart) {
            window.gpsChart.updateOptions({
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                name: {
                                    color: themeColors.text
                                },
                                value: {
                                    color: themeColors.donutTotal
                                },
                                total: {
                                    color: themeColors.text
                                }
                            }
                        }
                    }
                },
                theme: {
                    mode: isDark ? 'dark' : 'light'
                },
                tooltip: {
                    theme: isDark ? 'dark' : 'light'
                }
            });
        }

        // Update Priority Chart
        if (window.priorityChart) {
            window.priorityChart.updateOptions({
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                name: {
                                    color: themeColors.text
                                },
                                value: {
                                    color: themeColors.donutTotal
                                },
                                total: {
                                    color: themeColors.text
                                }
                            }
                        }
                    }
                },
                theme: {
                    mode: isDark ? 'dark' : 'light'
                }
            });
        }

        // Update Distributions Chart
        if (window.distChart) {
            window.distChart.updateOptions({
                xaxis: {
                    labels: {
                        style: {
                            colors: themeColors.text
                        }
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: themeColors.text
                        }
                    }
                },
                grid: {
                    borderColor: themeColors.grid
                },
                theme: {
                    mode: isDark ? 'dark' : 'light'
                },
                tooltip: {
                    theme: isDark ? 'dark' : 'light'
                }
            });
        }

        // Update Revision Chart
        if (window.revisionChart) {
            window.revisionChart.updateOptions({
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                name: { color: themeColors.text },
                                value: { color: themeColors.donutTotal },
                                total: { color: themeColors.text }
                            }
                        }
                    }
                },
                theme: { mode: isDark ? 'dark' : 'light' }
            });
        }

        // Update Problem Chart
        if (window.problemChart) {
            window.problemChart.updateOptions({
                xaxis: {
                    labels: { style: { colors: themeColors.text } }
                },
                yaxis: {
                    labels: { style: { colors: themeColors.text } }
                },
                grid: { borderColor: themeColors.grid },
                theme: { mode: isDark ? 'dark' : 'light' }
            });
        }
    };

    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.attributeName === "class") {
                updateCharts();
            }
        });
    });

    observer.observe(document.documentElement, {
        attributes: true
    });
});

function dashboardLayout() {
    return {
        // Dashboard layout is now static
    }
}
