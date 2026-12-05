# API User Rights

## Description
This external module allows users with User Rights permission in a project to control access to individual API methods. For example, you can allow a user to access the `Export Reports` method, but not the `Export Records` endpoint.

![Example1](images/api_user_rights_project_page.png)
*Example of the API User Rights link on the project page*

![Example2](images/api_user_rights_selecting_methods.gif)
*API User Rights editor*

![Example3](images/api_user_rights_filtering_methods.gif)
*Filtering methods in the editor*

![Example4](images/api_user_rights_csv_import.gif)
*Importing a CSV file*

![Example5](images/api_user_rights_snapshots_modal.png)
***History snapshots*** - *Snapshots are automatically taken when user rights are updated via CSV import and can manually be taken at any time.*

## Installation
Install through the REDCap Repo

Once installed and enabled in a project, users with User Rights permission (and REDCap administrators) will see a project link called `API User Rights`. This links to a page that allows them to select which API methods they want to allow users to access. As on REDCap's own User Rights page, users who are assigned to a Data Access Group only see and manage users in their own group.

## How API requests are checked

When the module is enabled in a project, every API request made with that project's API tokens is checked before REDCap runs it:

* If the user is allowed to use the requested API method, REDCap handles the request as usual.
* If not, REDCap responds with HTTP 403 and an error message in the format the request asked for (JSON, XML or CSV).
* Requests for API methods this module does not recognize are also rejected. This way, API methods added in future REDCap versions stay blocked until the module is updated to control them.
* A few API endpoints that expose no project data, or that are not tied to a project user, are not checked: field validation types and the device check used by the REDCap Mobile App, Advanced Link authentication, the Tableau connector page, and the MyCap participant endpoint.
* The Mobile App's file upload (`action=import_app`) is controlled by the `Import File` method.
* API methods provided by other external modules (`content=externalModule`) are controlled by REDCap's own *API Modules* user right, not by this module.

## Configuration

### Default Rights

There is both a system-level and project-level configuration for the set of API User Rights that will be applied to users in a project by default. The base level default is to disallow any access to the API by default. However, this can be changed by selecting the API methods that should be allowed by default.

There is a corresponding project-level configuration that allows you to override the system-level default. This lets individual projects define the set of API methods they want to allow by default. Only users with User Rights permission in the project who are not assigned to a Data Access Group (and administrators) can change the project-level default, because it applies to every user in the project.

Defaults apply to every user who has not been given specific API rights on the `API User Rights` page, and to API methods that did not exist when a user's rights were last saved. Changing a default therefore immediately affects those users.
