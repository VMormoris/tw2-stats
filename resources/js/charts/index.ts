import { defineComponent, h, ref, type Component, type PropType } from 'vue';
import { Scatter, Bar, Pie } from 'vue-chartjs';
import { Chart, registerables, type ChartData, type ChartOptions, type ChartType } from 'chart.js';
Chart.register(...registerables);

/** A value at a unix like timestamp in miliseconds */
export interface Point { x: number; y: number; }

Chart.defaults.color = '#bcc1c8';
Chart.defaults.borderColor = '#bcc1c824';
Chart.defaults.font.family = '"Figtree Variable", sans-serif';
Chart.defaults.plugins.legend.labels.boxWidth = 14;
Chart.defaults.elements.arc.borderColor = '#10151b';
Chart.defaults.elements.line.borderWidth = 2;

/** Colors of the series that have no meaning of their own, e.g. the top 5 tribes */
export const palette = ['#b6baff', '#88cbb4', '#91baf4', '#ef8f7e', '#df99c3', '#e4df94', '#9fa9b8'];

const font = '12px "Figtree Variable"';
/** Whether the font has loaded: a chart drawn earlier would keep the sizes of another font's labels, and cut them */
const measurable = ref(document.fonts.check(font));
if(!measurable.value)
    document.fonts.load(font).catch(() => {}).then(() => { measurable.value = true; });

/** Wraps a vue-chartjs component in the container that gives the chart its size, and says when it has no data */
function framed<T extends ChartType, D extends unknown[], L = unknown>(component: Component)
{
    return defineComponent({
        inheritAttrs: false,
        props: {
            data: { type: Object as PropType<ChartData<T, D, L>>, required: true },
            options: Object as PropType<ChartOptions<T>>
        },
        setup(props, { attrs })
        {
            return () => {
                const empty = !props.data.datasets.some((dataset) => dataset.data.length);
                //An empty time axis shows the Unix epoch as if it were a date
                const hidden = empty && component !== Pie ? { scales: { x: { display: false }, y: { display: false } } } : {};
                return h('div', { ...attrs, class: ['plot', attrs.class, { empty }] }, [
                    measurable.value ? h(component, { data: props.data, options: { maintainAspectRatio: false, ...props.options, ...hidden } }) : null,
                    empty ? h('span', 'No data for this period') : null
                ]);
            };
        }
    });
}

export const ScatterChart = framed<'scatter', Point[]>(Scatter);
export const BarChart = framed<'bar', Point[], number>(Bar);
export const PieChart = framed<'pie', number[], string>(Pie);
