@props(['feedback'])
@php($visible = $feedback->isVisible())
<x-admin.status-badge :status="$visible ? 'APPROVED' : 'HIDDEN'" :label="$visible ? 'Visible' : 'Hidden'" />
