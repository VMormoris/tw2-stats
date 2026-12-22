import { defineComponent, h, type Component, type PropType } from 'vue';
import { Scatter, Bar, Pie } from 'vue-chartjs';
import { Chart, registerables, type ChartData, type ChartOptions, type ChartType, type DefaultDataPoint } from 'chart.js';
Chart.register(...registerables);

/** A value at a unix like timestamp in miliseconds */
export interface Point { x: number; y: number; }

/**
 * Wraps a vue-chartjs component in the markup vue-chart-3 rendered, which the
 * pages are laid out for: a relative container that receives the component's
 * attributes, around a 400x400 canvas limited to the container's size.
 */
function framed<T extends ChartType, D = DefaultDataPoint<T>, L = unknown>(component: Component)
{
    return defineComponent({
        inheritAttrs: false,
        props: {
            data: { type: Object as PropType<ChartData<T, D, L>>, required: true },
            options: Object as PropType<ChartOptions<T>>
        },
        setup(props, { attrs })
        {
            return () => h('div', { ...attrs, style: [{ maxWidth: '100%' }, attrs.style, { position: 'relative' }] }, [
                h(component, {
                    data: props.data,
                    options: props.options ?? {},
                    width: 400,
                    height: 400,
                    style: { maxWidth: '100%', maxHeight: '100%' }
                })
            ]);
        }
    });
}

export const ScatterChart = framed<'scatter'>(Scatter);
export const BarChart = framed<'bar', Point[], number>(Bar);
export const PieChart = framed<'pie', number[], string>(Pie);
