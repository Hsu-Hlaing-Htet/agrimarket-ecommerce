@props(['context' => 'Admin Panel', 'admin' => true])

<x-portal.header :context="$context" :role-label="$admin ? 'Administrator' : 'Farmer'" :has-sidebar="true" :admin="$admin" :workspace="true" />
