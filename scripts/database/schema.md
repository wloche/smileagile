classDiagram
direction BT
class message {
   varchar(255) roles
   varchar(255) subject
   text body
   int(11) owner_id
   datetime created_on
   datetime updated_on
   datetime sent_on
   int(11) message_id
}
class message_user {
   int(11) message_id
   int(11) user_id
   datetime created_on
   datetime sent_on
}
class organization {
   int(11) user_id
   varchar(36) uuid
   varchar(45) name
   int(11) day_shift
   int(11) aggregated_weeks
   varchar(255) chart_filename
   datetime created_on
   datetime updated_on
   int(11) organization_id
}
class organization_team {
   tinyint(1) is_shared_across_org
   datetime created_on
   int(11) organization_id
   int(11) team_id
}
class ownership {
   int(11) user_id
   enum('teams', 'organizations') resource
   int(11) team_id
   int(11) organization_id
   tinyint(1) is_favorite
   datetime created_on
   datetime updated_on
   int(11) ownership_id
}
class role {
   datetime created_on
   datetime updated_on
   int(11) user_id
   enum('guest', 'users.admin', 'teams.admin', 'teams.owner', 'organizations.admin', 'organizations.owner', 'admin') role
}
class setting {
   varchar(36) domain
   varchar(255) key
   varchar(255) value
   datetime created_on
   datetime updated_on
   int(11) setting_id
}
class survey {
   varchar(36) uuid
   varchar(45) name
   tinyint(1) is_anonymous
   tinyint(1) is_closed
   int(11) team_id
   date valid_from
   date valid_to
   datetime created_on
   datetime updated_on
   int(11) survey_id
}
class team {
   int(11) user_id
   varchar(36) uuid
   varchar(45) name
   varchar(48) picture_name
   varchar(255) survey_pattern
   varchar(255) chart_filename
   int(11) survey_wording
   datetime created_on
   datetime updated_on
   int(11) team_id
}
class teammate {
   int(11) team_id
   varchar(45) first_name
   varchar(45) last_name
   varchar(45) nickname
   varchar(255) email
   datetime created_on
   datetime updated_on
   int(11) teammate_id
}
class token {
   enum('teams', 'organizations') resource
   int(11) team_id
   int(11) organization_id
   text jwt
   datetime created_on
   datetime updated_on
   int(11) token_id
}
class user {
   varchar(36) uuid
   varchar(255) email
   varchar(255) firstname
   varchar(255) middlename
   varchar(255) lastname
   varchar(5) language
   varchar(20) plan
   tinyint(4) is_email_validated
   tinyint(4) is_active
   date plan_expires
   tinyint(1) is_sharing_teams_with_peers
   tinyint(1) is_sharing_teams_across_org
   varchar(255) hash
   varchar(36) api_key
   datetime created_on
   datetime updated_on
   datetime validated_on
   datetime connected_on
   int(11) user_id
}
class vote {
   int(11) survey_id
   int(11) teammate_id
   int(11) happiness
   varchar(500) comment
   varchar(36) undo_token
   datetime created_on
   datetime updated_on
   int(11) vote_id
}

message  -->  user : owner_id:user_id
message_user  -->  message : message_id
message_user  -->  user : user_id
organization  -->  user : user_id
organization_team  -->  organization : organization_id
organization_team  -->  team : team_id
ownership  -->  organization : organization_id
ownership  -->  team : team_id
ownership  -->  user : user_id
role  -->  user : user_id
survey  -->  team : team_id
team  -->  user : user_id
teammate  -->  team : team_id
token  -->  organization : organization_id
token  -->  team : team_id
vote  -->  survey : survey_id
vote  -->  teammate : teammate_id
