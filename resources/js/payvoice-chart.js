import Alpine from 'alpinejs';

function computeNiceScale(maxValue) {
    if (maxValue <= 0) {
        return { niceMax: 5, step: 1 };
    }

    if (maxValue <= 5) {
        return { niceMax: Math.max(2, maxValue), step: 1 };
    }

    const rawStep = maxValue / 5;
    const magnitude = Math.pow(10, Math.floor(Math.log10(rawStep)));
    const normalized = rawStep / magnitude;

    let multiplier = 10;
    if (normalized <= 1) {
        multiplier = 1;
    } else if (normalized <= 2) {
        multiplier = 2;
    } else if (normalized <= 5) {
        multiplier = 5;
    }

    const step = Math.max(1, Math.round(multiplier * magnitude));
    const niceMax = Math.max(step, Math.ceil(maxValue / step) * step);

    return { niceMax, step };
}

function drawRoundedTopRect(ctx, x, y, width, height, radius) {
    const r = Math.max(0, Math.min(radius, width / 2, height));
    ctx.beginPath();
    ctx.moveTo(x, y + height);
    ctx.lineTo(x, y + r);
    ctx.quadraticCurveTo(x, y, x + r, y);
    ctx.lineTo(x + width - r, y);
    ctx.quadraticCurveTo(x + width, y, x + width, y + r);
    ctx.lineTo(x + width, y + height);
    ctx.closePath();
    ctx.fill();
}

Alpine.data('payvoiceChart', (config) => ({
    labels: Array.isArray(config?.labels) ? config.labels : [],
    values: Array.isArray(config?.values) ? config.values : [],
    seriesLabel: config?.series_label || '',
    chartType: 'line',
    hoverIndex: null,
    plot: null,
    resizeObserver: null,
    tooltip: {
        visible: false,
        x: 0,
        y: 0,
        label: '',
        valueText: '',
    },

    init() {
        this.$nextTick(() => {
            this.draw();
            if (typeof ResizeObserver !== 'undefined' && this.$refs.container) {
                this.resizeObserver = new ResizeObserver(() => this.draw());
                this.resizeObserver.observe(this.$refs.container);
            }
        });
    },

    destroy() {
        if (this.resizeObserver) {
            this.resizeObserver.disconnect();
            this.resizeObserver = null;
        }
    },

    setChartType(type) {
        if (type !== 'line' && type !== 'bar') {
            return;
        }
        this.chartType = type;
        this.clearHover();
        this.draw();
    },

    xFor(index) {
        if (!this.plot) {
            return 0;
        }

        const { padLeft, plotWidth, count } = this.plot;
        if (this.chartType === 'bar') {
            const slotWidth = plotWidth / count;
            return padLeft + (index + 0.5) * slotWidth;
        }

        if (count <= 1) {
            return padLeft + plotWidth / 2;
        }

        return padLeft + (index / (count - 1)) * plotWidth;
    },

    handlePointerMove(event) {
        if (!this.plot || !this.$refs.canvas || !this.$refs.container || this.labels.length === 0) {
            return;
        }

        const clientX = event.touches ? event.touches[0]?.clientX : event.clientX;
        if (typeof clientX !== 'number') {
            return;
        }

        const rect = this.$refs.canvas.getBoundingClientRect();
        const localX = clientX - rect.left;
        const { padLeft, plotWidth, count, niceMax, plotBottom, plotHeight } = this.plot;

        if (localX < padLeft - 12 || localX > padLeft + plotWidth + 12) {
            this.clearHover();
            return;
        }

        let index;
        if (this.chartType === 'bar') {
            index = Math.floor(((localX - padLeft) / plotWidth) * count);
        } else if (count <= 1) {
            index = 0;
        } else {
            index = Math.round(((localX - padLeft) / plotWidth) * (count - 1));
        }

        index = Math.max(0, Math.min(count - 1, index));

        const value = Number(this.values[index] ?? 0);
        const pointX = this.xFor(index);
        const pointY = plotBottom - (value / niceMax) * plotHeight;

        const containerWidth = this.$refs.container.clientWidth;
        const tooltipWidth = 140;
        const clampedX = Math.max(
            tooltipWidth / 2 + 8,
            Math.min(containerWidth - tooltipWidth / 2 - 8, pointX)
        );
        const clampedY = Math.max(46, pointY - 12);

        this.hoverIndex = index;
        this.tooltip = {
            visible: true,
            x: clampedX,
            y: clampedY,
            label: this.labels[index],
            valueText: `${value.toLocaleString('en-US')} ${this.seriesLabel}`,
        };

        this.draw();
    },

    clearHover() {
        if (this.hoverIndex === null && !this.tooltip.visible) {
            return;
        }
        this.hoverIndex = null;
        this.tooltip.visible = false;
        this.draw();
    },

    draw() {
        const container = this.$refs.container;
        const canvas = this.$refs.canvas;
        if (!container || !canvas) {
            return;
        }

        const width = container.clientWidth;
        const height = container.clientHeight;
        if (width === 0 || height === 0) {
            return;
        }

        const dpr = window.devicePixelRatio || 1;
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);

        const ctx = canvas.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, width, height);

        const count = this.labels.length;
        if (count === 0) {
            return;
        }

        const maxValue = Math.max(0, ...this.values);
        const { niceMax, step } = computeNiceScale(maxValue);

        const fontFamily = 'Vazir, system-ui, -apple-system, sans-serif';
        ctx.font = `11px ${fontFamily}`;

        let maxTickWidth = 0;
        for (let v = 0; v <= niceMax; v += step) {
            maxTickWidth = Math.max(maxTickWidth, ctx.measureText(v.toLocaleString('en-US')).width);
        }

        const padTop = 18;
        const padRight = 18;
        const padBottom = 34;
        const padLeft = Math.max(42, Math.ceil(maxTickWidth) + 14);
        const plotWidth = Math.max(10, width - padLeft - padRight);
        const plotHeight = Math.max(10, height - padTop - padBottom);
        const plotBottom = padTop + plotHeight;

        this.plot = {
            padLeft,
            padTop,
            plotWidth,
            plotHeight,
            plotBottom,
            count,
            niceMax,
        };

        // Gridlines and Y-axis ticks
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        ctx.lineWidth = 1;

        for (let v = 0; v <= niceMax; v += step) {
            const y = Math.round(plotBottom - (v / niceMax) * plotHeight) + 0.5;
            ctx.strokeStyle = v === 0 ? '#ced4da' : '#eef1f4';
            ctx.beginPath();
            ctx.moveTo(padLeft, y);
            ctx.lineTo(padLeft + plotWidth, y);
            ctx.stroke();

            ctx.fillStyle = '#6c757d';
            ctx.fillText(v.toLocaleString('en-US'), padLeft - 8, y);
        }

        // X-axis labels (non-overlapping)
        const sampleLabelWidth = ctx.measureText(this.labels[0] || '2026-01-01').width;
        const minSpacing = Math.max(76, sampleLabelWidth + 16);
        const maxLabels = Math.max(2, Math.floor(plotWidth / minSpacing));
        const labelStep = Math.max(1, Math.ceil(count / maxLabels));

        ctx.fillStyle = '#6c757d';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';

        let lastDrawnX = -Infinity;
        for (let i = 0; i < count; i += labelStep) {
            const x = this.xFor(i);
            const clampedX = Math.min(width - sampleLabelWidth / 2 - 4, Math.max(sampleLabelWidth / 2 + 4, x));
            ctx.fillText(this.labels[i], clampedX, plotBottom + 10);
            lastDrawnX = clampedX;
        }

        if (count > 1 && (count - 1) % labelStep !== 0) {
            const lastX = Math.min(width - sampleLabelWidth / 2 - 4, this.xFor(count - 1));
            if (lastX - lastDrawnX >= minSpacing) {
                ctx.fillText(this.labels[count - 1], lastX, plotBottom + 10);
            }
        }

        // Hover vertical guide
        if (this.hoverIndex !== null) {
            const hx = this.xFor(this.hoverIndex);
            ctx.save();
            ctx.strokeStyle = '#adb5bd';
            ctx.setLineDash([4, 4]);
            ctx.beginPath();
            ctx.moveTo(hx, padTop);
            ctx.lineTo(hx, plotBottom);
            ctx.stroke();
            ctx.restore();
        }

        if (this.chartType === 'bar') {
            const slotWidth = plotWidth / count;
            const barWidth = Math.max(2, Math.min(28, slotWidth * 0.66));

            for (let i = 0; i < count; i++) {
                const value = Number(this.values[i] ?? 0);
                const barHeight = (value / niceMax) * plotHeight;
                if (barHeight <= 0) {
                    continue;
                }

                const bx = this.xFor(i) - barWidth / 2;
                const by = plotBottom - barHeight;
                ctx.fillStyle = i === this.hoverIndex ? '#0a58ca' : 'rgba(13, 110, 253, 0.85)';
                drawRoundedTopRect(ctx, bx, by, barWidth, barHeight, 4);
            }

            return;
        }

        // Area fill
        const gradient = ctx.createLinearGradient(0, padTop, 0, plotBottom);
        gradient.addColorStop(0, 'rgba(13, 110, 253, 0.22)');
        gradient.addColorStop(1, 'rgba(13, 110, 253, 0.01)');

        ctx.beginPath();
        ctx.moveTo(this.xFor(0), plotBottom);
        for (let i = 0; i < count; i++) {
            const y = plotBottom - (Number(this.values[i] ?? 0) / niceMax) * plotHeight;
            ctx.lineTo(this.xFor(i), y);
        }
        ctx.lineTo(this.xFor(count - 1), plotBottom);
        ctx.closePath();
        ctx.fillStyle = gradient;
        ctx.fill();

        // Line stroke
        ctx.beginPath();
        for (let i = 0; i < count; i++) {
            const x = this.xFor(i);
            const y = plotBottom - (Number(this.values[i] ?? 0) / niceMax) * plotHeight;
            if (i === 0) {
                ctx.moveTo(x, y);
            } else {
                ctx.lineTo(x, y);
            }
        }
        ctx.strokeStyle = '#0d6efd';
        ctx.lineWidth = 2.2;
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        ctx.stroke();

        // Data points (only draw all dots when <= 35 days so dense charts stay clean)
        if (count <= 35) {
            for (let i = 0; i < count; i++) {
                if (i === this.hoverIndex) {
                    continue;
                }
                const x = this.xFor(i);
                const y = plotBottom - (Number(this.values[i] ?? 0) / niceMax) * plotHeight;
                ctx.beginPath();
                ctx.arc(x, y, 3, 0, Math.PI * 2);
                ctx.fillStyle = '#ffffff';
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = '#0d6efd';
                ctx.stroke();
            }
        }

        if (this.hoverIndex !== null) {
            const hx = this.xFor(this.hoverIndex);
            const hy = plotBottom - (Number(this.values[this.hoverIndex] ?? 0) / niceMax) * plotHeight;
            ctx.beginPath();
            ctx.arc(hx, hy, 5, 0, Math.PI * 2);
            ctx.fillStyle = '#0d6efd';
            ctx.fill();
            ctx.lineWidth = 2;
            ctx.strokeStyle = '#ffffff';
            ctx.stroke();
        }
    },
}));
