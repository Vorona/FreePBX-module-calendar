<?php

namespace FreePBX\modules\Calendar\Api\Rest;

use FreePBX\modules\Api\Rest\Base;

class Calendar extends Base {
    protected $module = 'calendar';

    public function __construct($freepbx, $module) {
        parent::__construct($freepbx, $module);
        $this->freepbx->Modules->loadFunctionsInc($module);
    }

    public function setupRoutes($app) {
        /**
         * @verb    GET
         * @returns - the calendar list
         * @uri     /calendar
         */
        $freepbx = $this->freepbx;
        $app->get('/', function($request, $response, $args) use($freepbx) {
            $list = [];
            $calendars = $freepbx->Calendar->listCalendars();

            foreach ($calendars as $id => $calendar) {
                $entry = new \stdClass();
                $entry->id = $id;
                $entry->name = $calendar['name'];
                //$entry->type = $calendar['type'];
                $list[$id] = $entry;
            }

            $list = !empty($list)? $list : false;
            $response->getBody()->write(json_encode($list));
            return $response->withHeader('Content-Type', 'application/json');
        })->add($this->checkAllReadScopeMiddleware());

        /**
         * @verb    GET
         * @returns - the calendar groups list
         * @uri     /calendar/groups
         */
        $app->get('/groups', function($request, $response, $args) use($freepbx) {
            $list = [];
            $groups = $freepbx->Calendar->listGroups();

            foreach ($groups as $id => $group) {
                $entry = new \stdClass();
                $entry->id = $id;
                $entry->name = $group['name'];
                $entry->calendars = isset($group['calendars']) ? $group['calendars'] : [];
                $entry->categories = isset($group['categories']) ? $group['categories'] : [];
                $entry->events = isset($group['events']) ? $group['events'] : [];
                $entry->expand = isset($group['expand']) ? $group['expand'] : false;
                $list[$id] = $entry;
            }

            $list = !empty($list)? $list : false;
            $response->getBody()->write(json_encode($list));
            return $response->withHeader('Content-Type', 'application/json');
        })->add($this->checkAllReadScopeMiddleware());

        /**
         * @verb    GET
         * @returns - the calendar group data
         * @uri     /calendar/groups/:id
         */
        $app->get('/groups/{id}', function($request, $response, $args) use($freepbx) {
            $group = $freepbx->Calendar->getGroup($args['id']);
            if (!$group) {
                $response->getBody()->write(json_encode(false));
                return $response->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode($group));
            return $response->withHeader('Content-Type', 'application/json');
        })->add($this->checkAllReadScopeMiddleware());

        /**
         * @verb    PUT
         * @returns - edit result
         * @uri     /calendar/groups/:id
         */
        $app->put('/groups/{id}', function($request, $response, $args) use($freepbx) {
            $group = $freepbx->Calendar->getGroup($args['id']);
            if (!$group) {
                $response->getBody()->write(json_encode(false));
                return $response->withHeader('Content-Type', 'application/json');
            }

            $params = $request->getParsedBody();
            if (!isset($params['name'])) {
                $params['name'] = $group['name'];
            }
            if (!isset($params['calendars'])) {
                $params['calendars'] = isset($group['calendars']) ? $group['calendars'] : [];
            }
            if (!isset($params['categories'])) {
                $params['categories'] = isset($group['categories']) ? $group['categories'] : [];
            }
            if (!isset($params['events'])) {
                $params['events'] = isset($group['events']) ? $group['events'] : [];
            }
            if (!isset($params['expand'])) {
                $params['expand'] = isset($group['expand']) ? $group['expand'] : false;
            }

            try {
                $ret = $freepbx->Calendar->updateGroup($args['id'], $params['name'], $params['calendars'], $params['categories'], $params['events'], $params['expand']);
                needreload();
            } catch (\Exception) {
                $ret = false;
            }
            $response->getBody()->write(json_encode($ret));
            return $response->withHeader('Content-Type', 'application/json');
        })->add($this->checkAllWriteScopeMiddleware());

        /**
         * @verb    GET
         * @returns - the calendar data
         * @uri     /calendar/:id
         */
        $app->get('/{id}', function($request, $response, $args) use($freepbx) {
            $calendar = $freepbx->Calendar->getCalendarById($args['id']);
            if (!$calendar) {
                $response->getBody()->write(json_encode(false));
                return $response->withHeader('Content-Type', 'application/json');
            }

            $entry = new \stdClass();
            $entry->id = $calendar['id'];
            $entry->name = $calendar['name'];
            $entry->description = $calendar['description'];
            $entry->timezone = $calendar['timezone'];
            switch ($calendar['type']) {
                case 'local':
                    break;
                case 'ical':
                    $entry->url = $calendar['url'];
                    $entry->next = $calendar['next'];
                    break;
                case 'ews':
                    $entry->email = $calendar['email'];
                    $entry->username = $calendar['username'];
                    $entry->password = $calendar['password'];
                    $entry->url = $calendar['url'];
                    $entry->version = $calendar['version'];
                    break;
                case 'caldav':
                    $entry->purl = $calendar['purl'];
                    $entry->username = $calendar['username'];
                    $entry->password = $calendar['password'];
                    break;
            }

            $entry = !empty($entry) ? $entry : false;
            $response->getBody()->write(json_encode($entry));
            return $response->withHeader('Content-Type', 'application/json');
        })->add($this->checkAllReadScopeMiddleware());

        /**
         * @verb    PUT
         * @returns - edit result
         * @uri     /calendar/:id
         */
        $app->put('/{id}', function($request, $response, $args) use($freepbx) {
            $calendar = $freepbx->Calendar->getCalendarById($args['id']);
            if (!$calendar) {
                $response->getBody()->write(json_encode(false));
                return $response->withHeader('Content-Type', 'application/json');
            }

            $params = $request->getParsedBody();
            if (!isset($params['name'])) {
                $params['name'] = $calendar['name'];
            }
            if (!isset($params['description'])) {
                $params['description'] = $calendar['description'];
            }
            if (!isset($params['timezone'])) {
                $params['timezone'] = $calendar['timezone'];
            }

            switch ($calendar['type']) {
                case 'local':
                    break;
                case 'ical':
                    if (!isset($params['url'])) {
                        $params['url'] = $calendar['url'];
                    }
                    if (!isset($params['next'])) {
                        $params['next'] = $calendar['next'];
                    }
                    break;
                case 'ews':
                    if (!isset($params['email'])) {
                        $params['email'] = $calendar['email'];
                    }
                    if (!isset($params['username'])) {
                        $params['username'] = $calendar['username'];
                    }
                    if (!isset($params['password'])) {
                        $params['password'] = $calendar['password'];
                    }
                    if (!isset($params['url'])) {
                        $params['url'] = $calendar['url'];
                    }
                    if (!isset($params['version'])) {
                        $params['version'] = $calendar['version'];
                    }
                    break;
                case 'caldav':
                    if (!isset($params['purl'])) {
                        $params['purl'] = $calendar['purl'];
                    }
                    if (!isset($params['username'])) {
                        $params['username'] = $calendar['username'];
                    }
                    if (!isset($params['password'])) {
                        $params['password'] = $calendar['password'];
                    }
                    break;
            }

            try {
                $ret = $calendar['calendar']->updateCalendar($params);
                needreload();
            } catch (\Exception) {
                $ret = false;
            }
            $response->getBody()->write(json_encode($ret));
            return $response->withHeader('Content-Type', 'application/json');
        })->add($this->checkAllWriteScopeMiddleware());

        /**
         * @verb    GET
         * @returns - a list of next events for a given date (or today), or all events between start and end
         * @uri     /calendar/events/:id
         */
        $app->get('/events/{id}', function($request, $response, $args) use($freepbx) {
            $calendar = $freepbx->Calendar->getCalendarById($args['id']);
            if (empty($calendar)) {
                $response->getBody()->write(json_encode(false));
                return $response->withHeader('Content-Type', 'application/json');
            }
            $params = $request->getParsedBody();

            if (!empty($params['start']) && !empty($params['end'])) {
                $start = new \DateTime($params['start']);
                $end = new \DateTime($params['end']);
                $events = $calendar['calendar']->getEventsBetween($start, $end);
            } else {
                // Legacy behavior: get next event for a specific date or today
                if (!empty($params['date'])) {
                    $calendar['calendar']->setNow($params['date']);
                }
                $events = $calendar['calendar']->getNextEvent();
            }
            $response->getBody()->write(json_encode($events));
            return $response->withHeader('Content-Type', 'application/json');
        })->add($this->checkAllReadScopeMiddleware());

        /**
         * @verb    PUT
         * @returns - the result for adding/update an event for a calendar
         * @uri     /calendar/events/:id
         */
        $app->put('/events/{id}', function($request, $response, $args) use($freepbx) {
            $calendar = $freepbx->Calendar->getCalendarById($args['id']);
            if (empty($calendar) || $calendar['type'] !== 'local') {
                $response->getBody()->write(json_encode(false));
                return $response->withHeader('Content-Type', 'application/json');
            }

            $params = $request->getParsedBody();
            if (empty($params['eventid'])) { // edit or update
                $params['eventid'] = 'new';
            }

            try {
                $calendar['calendar']->updateEvent($params);
                needreload();

                $ret = true;
            } catch (\Exception) {
                $ret = false;
            }
            $response->getBody()->write(json_encode($ret));
            return $response->withHeader('Content-Type', 'application/json');
        })->add($this->checkAllWriteScopeMiddleware());

        /**
         * @verb    DELETE
         * @returns - the result for deleting an event from a calendar
         * @uri     /calendar/events/:id
         */
        $app->delete('/events/{id}', function($request, $response, $args) use($freepbx) {
            $calendar = $freepbx->Calendar->getCalendarById($args['id']);
            if (empty($calendar) || $calendar['type'] !== 'local') {
                $response->getBody()->write(json_encode(false));
                return $response->withHeader('Content-Type', 'application/json');
            }

            $params = $request->getParsedBody();
            if (empty($params['eventid'])) {
                $response->getBody()->write(json_encode(false));
                return $response->withHeader('Content-Type', 'application/json');
            }

            try {
                $calendar['calendar']->deleteEvent($params['eventid']);
                needreload();
                $ret = true;
            } catch (\Exception) {
                $ret = false;
            }
            $response->getBody()->write(json_encode($ret));
            return $response->withHeader('Content-Type', 'application/json');
        })->add($this->checkAllWriteScopeMiddleware());
    }
}
