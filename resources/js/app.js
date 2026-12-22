import './bootstrap';
import 'flowbite';

import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';



function getRandomColor() {
    const letters = '0123456789ABCDEF';
    let color = '#';
    for (let i = 0; i < 6; i++) {
        color += letters[Math.floor(Math.random() * 16)];
    }
    return color;

}
// Calendario-1
var calendarEl = document.getElementById('calendar-1');

if (calendarEl) {
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',

        height: window.innerHeight * 0.7,
        contentHeight: 'auto',


        width: window.innerWidth * 0.9,
        aspectRatio: 1.5,


        windowResize: function (view) {
            calendar.setOption('height', window.innerHeight * 0.7);
            calendar.setOption('width', window.innerWidth * 0.9);
        },
        locale: 'pt',
        headerToolbar: {
            left: 'prev,today,next',
            center: 'title',
            right: 'timeGridWeek,dayGridMonth,timeGridDay'
        },
        nowIndicator: true,
        editable: true,
        selectable: true,
        eventColor: '#A51111',
        eventTextColor: '#ffffff',
        events: window.events.map(function (event) {

            return {
                title: event.title,
                start: event.start,
                end: event.end,
                color: getRandomColor()
            };
        }),
    });


    calendar.render();
}



// Calendario-2

var calendarE2 = document.getElementById('calendar-2');

if (calendarE2) {
    var calendar2 = new 2(calendarE2, {
        plugins: [dayGridPlugin],
        height: 450,
        locale: setLocale,
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'title',
            right: 'prev,today,next'
        },
        events: '/'
        ,
        eventColor: '#ffcc00',
        eventTextColor: '#ffffff',

    });

    calendar2.render();
}
